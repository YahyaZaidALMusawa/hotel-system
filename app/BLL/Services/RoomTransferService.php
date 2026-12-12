<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\StayOperationsRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use Carbon\Carbon;

class RoomTransferService
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly RoomRepositoryInterface $rooms,
        private readonly StayOperationsRepositoryInterface $stayOps,
        private readonly SeasonPricingService $pricing,
        private readonly RoomManagementService $roomManagement,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listTransfers(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->stayOps->listTransfers()->map(fn ($tr) => [
            'transfer_id' => (int) $tr->transfer_id,
            'transfer_date' => $tr->transfer_date->format('Y-m-d'),
            'reason' => $tr->reason,
            'price_difference' => (float) $tr->price_difference,
            'booking_id' => (int) $tr->bookingRoom?->booking_id,
            'customer_name' => $tr->bookingRoom?->booking?->customer?->full_name ?? '',
            'to_room_number' => $tr->toRoom?->room_number ?? '',
        ])->all();
    }

    public function transferRoom(UserDTO $actor, int $bookingRoomId, int $toRoomId, string $reason): array
    {
        $this->permissions->authorize($actor, Permission::ROOMS_TRANSFER);

        if (trim($reason) === '') {
            throw new BusinessRuleException('يجب ذكر سبب نقل الغرفة.');
        }

        $bookingRoom = $this->bookings->findBookingRoomById($bookingRoomId);
        if (! $bookingRoom) {
            throw new EntityNotFoundException('سجل غرفة الحجز غير موجود.');
        }

        $booking = $bookingRoom->booking;
        if (! in_array($booking->booking_status, [BookingStatus::CONFIRMED->value, BookingStatus::CHECKED_IN->value], true)) {
            throw new BusinessRuleException('يمكن نقل الغرفة فقط للحجوزات المؤكدة أو المقيمة.');
        }

        if ((int) $bookingRoom->room_id === $toRoomId) {
            throw new BusinessRuleException('لا يمكن نقل النزيل إلى نفس الغرفة الحالية.');
        }

        $targetRoom = $this->rooms->findById($toRoomId);
        if (! $targetRoom) {
            throw new EntityNotFoundException('الغرفة الهدف غير موجودة.');
        }

        if ($targetRoom->status?->status_code !== RoomStatusCode::AVAILABLE->value) {
            throw new BusinessRuleException("الغرفة الهدف {$targetRoom->room_number} ليست متاحة وجاهزة حالياً (الحالة: {$targetRoom->status?->status_name}).");
        }

        $today = Carbon::today()->startOfDay();
        $effectiveStart = $bookingRoom->check_in_date->gt($today) ? $bookingRoom->check_in_date->copy() : $today;
        $checkOut = $bookingRoom->check_out_date->copy()->startOfDay();

        $available = $this->rooms->isRoomAvailableForPeriod(
            $toRoomId,
            $effectiveStart->toDateString(),
            $checkOut->toDateString(),
            (int) $bookingRoom->booking_room_id
        );

        if (! $available) {
            throw new BusinessRuleException("الغرفة الهدف {$targetRoom->room_number} محجوزة خلال الفترة المتبقية.");
        }

        $remainingNights = max(1, (int) $effectiveStart->diffInDays($checkOut));
        $resolvedTargetPrice = $this->pricing->resolveEffectivePrice($targetRoom, $effectiveStart->toDateString());
        $priceDifference = round(($resolvedTargetPrice['price'] - (float) $bookingRoom->nightly_price) * $remainingNights, 2);

        return $this->tx->run(function () use ($actor, $bookingRoom, $booking, $targetRoom, $reason, $priceDifference) {
            $oldRoomNumber = $bookingRoom->room->room_number;
            $oldRoomId = (int) $bookingRoom->room_id;

            $transfer = $this->stayOps->createTransfer([
                'transfer_date' => Carbon::today()->toDateString(),
                'reason' => trim($reason),
                'price_difference' => $priceDifference,
                'booking_room_id' => $bookingRoom->booking_room_id,
                'to_room_id' => $targetRoom->room_id,
            ]);

            $this->bookings->updateBookingRoom((int) $bookingRoom->booking_room_id, [
                'room_id' => $targetRoom->room_id,
            ]);

            $isCheckedIn = $booking->booking_status === BookingStatus::CHECKED_IN->value;

            $this->roomManagement->transitionRoomStatus(
                $oldRoomId,
                $isCheckedIn ? RoomStatusCode::CLEANING : RoomStatusCode::AVAILABLE,
                $actor->userId,
                "نقل النزيل من الغرفة {$oldRoomNumber} إلى {$targetRoom->room_number}"
            );

            $this->roomManagement->transitionRoomStatus(
                (int) $targetRoom->room_id,
                $isCheckedIn ? RoomStatusCode::OCCUPIED : RoomStatusCode::RESERVED,
                $actor->userId,
                "استقبال النزيل المنقول للحجز #{$booking->booking_id}"
            );

            $this->auditLog->log(
                $actor->userId,
                'ROOM_TRANSFER',
                "نقل الحجز #{$booking->booking_id} من غرفة {$oldRoomNumber} إلى {$targetRoom->room_number} (فرق السعر: {$priceDifference})"
            );

            return [
                'transfer_id' => (int) $transfer->transfer_id,
                'from_room_number' => $oldRoomNumber,
                'to_room_number' => $targetRoom->room_number,
                'price_difference' => $priceDifference,
            ];
        });
    }
}
