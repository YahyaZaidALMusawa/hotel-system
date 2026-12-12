<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\StayOperationsRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use Carbon\Carbon;

class StayExtensionService
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly RoomRepositoryInterface $rooms,
        private readonly StayOperationsRepositoryInterface $stayOps,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listExtensions(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->stayOps->listExtensions()->map(fn ($ext) => [
            'extension_id' => (int) $ext->extension_id,
            'extension_date' => $ext->extension_date->format('Y-m-d'),
            'new_check_out' => $ext->new_check_out->format('Y-m-d'),
            'extra_nights' => (int) $ext->extra_nights,
            'booking_room_id' => (int) $ext->booking_room_id,
            'booking_id' => (int) $ext->bookingRoom?->booking_id,
            'room_number' => $ext->bookingRoom?->room?->room_number ?? '',
            'customer_name' => $ext->bookingRoom?->booking?->customer?->full_name ?? '',
            'financial_impact' => round((int) $ext->extra_nights * (float) ($ext->bookingRoom?->nightly_price ?? 0), 2),
        ])->all();
    }

    public function extendStay(UserDTO $actor, int $bookingRoomId, string $newCheckOutDate): array
    {
        $this->permissions->authorize($actor, Permission::STAYS_EXTEND);

        $bookingRoom = $this->bookings->findBookingRoomById($bookingRoomId);
        if (! $bookingRoom) {
            throw new EntityNotFoundException('سجل غرفة الحجز غير موجود.');
        }

        $booking = $bookingRoom->booking;
        if (! in_array($booking->booking_status, [BookingStatus::CONFIRMED->value, BookingStatus::CHECKED_IN->value], true)) {
            throw new BusinessRuleException('يمكن تمديد الإقامة للحجوزات المؤكدة أو المقيمة فقط.');
        }

        $currentCheckOut = $bookingRoom->check_out_date->copy()->startOfDay();
        $newCheckOut = Carbon::parse($newCheckOutDate)->startOfDay();

        if ($newCheckOut->lte($currentCheckOut)) {
            throw new BusinessRuleException('تاريخ المغادرة الجديد يجب أن يكون بعد تاريخ المغادرة الحالي.');
        }

        $extraNights = (int) $currentCheckOut->diffInDays($newCheckOut);

        $available = $this->rooms->isRoomAvailableForPeriod(
            (int) $bookingRoom->room_id,
            $currentCheckOut->toDateString(),
            $newCheckOut->toDateString(),
            (int) $bookingRoom->booking_room_id
        );

        if (! $available) {
            throw new BusinessRuleException("الغرفة {$bookingRoom->room->room_number} محجوزة لنزيل آخر خلال فترة التمديد المطلوبة.");
        }

        return $this->tx->run(function () use ($actor, $bookingRoom, $newCheckOut, $extraNights) {
            $extension = $this->stayOps->createExtension([
                'extension_date' => Carbon::today()->toDateString(),
                'new_check_out' => $newCheckOut->toDateString(),
                'extra_nights' => $extraNights,
                'booking_room_id' => $bookingRoom->booking_room_id,
            ]);

            $this->bookings->updateBookingRoom((int) $bookingRoom->booking_room_id, [
                'check_out_date' => $newCheckOut->toDateString(),
            ]);

            $impact = round($extraNights * (float) $bookingRoom->nightly_price, 2);

            $this->auditLog->log(
                $actor->userId,
                'STAY_EXTENSION',
                "تمديد إقامة الغرفة {$bookingRoom->room->room_number} للحجز #{$bookingRoom->booking_id} بعدد {$extraNights} ليالٍ (الأثر المالي: {$impact})"
            );

            return [
                'extension_id' => (int) $extension->extension_id,
                'extra_nights' => $extraNights,
                'new_check_out' => $newCheckOut->toDateString(),
                'financial_impact' => $impact,
            ];
        });
    }
}
