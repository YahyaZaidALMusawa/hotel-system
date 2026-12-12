<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\StayOperationsRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use Carbon\Carbon;

class InspectionService
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly RoomRepositoryInterface $rooms,
        private readonly StayOperationsRepositoryInterface $stayOps,
        private readonly RoomManagementService $roomManagement,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listInspections(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::INSPECTIONS_MANAGE);

        return $this->stayOps->listInspections()->map(fn ($insp) => [
            'inspection_id' => (int) $insp->inspection_id,
            'inspection_date' => $insp->inspection_date->format('Y-m-d H:i'),
            'has_damage' => (bool) $insp->has_damage,
            'damage_cost' => (float) $insp->damage_cost,
            'booking_room_id' => (int) $insp->booking_room_id,
            'booking_id' => (int) $insp->bookingRoom?->booking_id,
            'room_number' => $insp->bookingRoom?->room?->room_number ?? '',
            'customer_name' => $insp->bookingRoom?->booking?->customer?->full_name ?? '',
        ])->all();
    }

    public function listPendingRooms(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::INSPECTIONS_MANAGE);

        return $this->stayOps->findPendingInspectionBookingRooms()->map(fn ($br) => [
            'booking_room_id' => (int) $br->booking_room_id,
            'booking_id' => (int) $br->booking_id,
            'room_id' => (int) $br->room_id,
            'room_number' => $br->room?->room_number ?? '',
            'customer_name' => $br->booking?->customer?->full_name ?? '',
            'check_out_date' => $br->check_out_date->format('Y-m-d'),
        ])->all();
    }

    /**
     * Record post-stay inspection for a booking room.
     * Charges damage_cost to guest booking total when has_damage=true.
     * Transitions room to AVAILABLE (if ready & no damage) or MAINTENANCE (if damaged).
     */
    public function recordInspection(
        UserDTO $actor,
        int $bookingRoomId,
        bool $hasDamage,
        float $damageCost = 0.0,
        bool $markReadyImmediately = true,
    ): array {
        $this->permissions->authorize($actor, Permission::INSPECTIONS_MANAGE);

        $bookingRoom = $this->bookings->findBookingRoomById($bookingRoomId);
        if (! $bookingRoom) {
            throw new EntityNotFoundException('سجل غرفة الحجز غير موجود.');
        }

        if ($this->stayOps->findInspectionByBookingRoomId($bookingRoomId)) {
            throw new BusinessRuleException('تم تسجيل فحص هذه الغرفة مسبقاً لهذا الحجز.');
        }

        if ($hasDamage && $damageCost <= 0) {
            throw new BusinessRuleException('يجب إدخال تكلفة الأضرار عند تسجيل وجود ضرر.');
        }

        $finalCost = $hasDamage ? round($damageCost, 2) : 0.0;

        return $this->tx->run(function () use ($actor, $bookingRoom, $hasDamage, $finalCost, $markReadyImmediately) {
            $inspection = $this->stayOps->createInspection([
                'inspection_date' => Carbon::now(),
                'has_damage' => $hasDamage,
                'damage_cost' => $finalCost,
                'booking_room_id' => $bookingRoom->booking_room_id,
            ]);

            if ($hasDamage) {
                $this->roomManagement->transitionRoomStatus(
                    (int) $bookingRoom->room_id,
                    RoomStatusCode::MAINTENANCE,
                    $actor->userId,
                    "رصد أضرار بعد الفحص بتكلفة {$finalCost}"
                );
            } elseif ($markReadyImmediately) {
                $this->roomManagement->transitionRoomStatus(
                    (int) $bookingRoom->room_id,
                    RoomStatusCode::AVAILABLE,
                    $actor->userId,
                    'اكتمال الفحص والتنظيف وجاهزية الغرفة'
                );
            }

            $this->auditLog->log(
                $actor->userId,
                'ROOM_INSPECTION',
                "فحص الغرفة {$bookingRoom->room->room_number} للحجز #{$bookingRoom->booking_id} (أضرار: " . ($hasDamage ? "نعم - {$finalCost}" : 'لا') . ')'
            );

            return [
                'inspection_id' => (int) $inspection->inspection_id,
                'has_damage' => $hasDamage,
                'damage_cost' => $finalCost,
            ];
        });
    }

    public function markRoomReady(UserDTO $actor, int $roomId): void
    {
        $this->permissions->authorize($actor, Permission::INSPECTIONS_MANAGE);

        $room = $this->rooms->findById($roomId);
        if (! $room) {
            throw new EntityNotFoundException('الغرفة غير موجودة.');
        }

        $this->tx->run(function () use ($actor, $room) {
            $this->roomManagement->transitionRoomStatus(
                (int) $room->room_id,
                RoomStatusCode::AVAILABLE,
                $actor->userId,
                'إتمام التجهيز والصيانة وإتاحة الغرفة للتسكين'
            );
        });
    }
}
