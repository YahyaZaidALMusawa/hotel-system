<?php

namespace App\BLL\Services;

use App\BLL\DTOs\RoomDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\RoomStatusRepositoryInterface;
use App\DAL\Contracts\RoomTypeRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Models\Room;

class RoomManagementService
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly RoomTypeRepositoryInterface $roomTypes,
        private readonly RoomStatusRepositoryInterface $roomStatuses,
        private readonly SeasonPricingService $pricing,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listRoomTypes(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::ROOMS_VIEW);

        return $this->roomTypes->all()->map(fn ($t) => [
            'room_type_id' => (int) $t->room_type_id,
            'type_name' => $t->type_name,
            'capacity' => (int) $t->capacity,
        ])->all();
    }

    public function listRoomStatuses(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::ROOMS_VIEW);

        return $this->roomStatuses->all()->map(fn ($s) => [
            'status_id' => (int) $s->status_id,
            'status_code' => $s->status_code,
            'status_name' => $s->status_name,
            'color' => $s->color,
        ])->all();
    }

    public function createRoomType(UserDTO $actor, string $typeName, int $capacity): array
    {
        $this->permissions->authorize($actor, Permission::ROOMS_MANAGE);

        if ($capacity < 1) {
            throw new BusinessRuleException('سعة نوع الغرفة يجب أن تكون 1 على الأقل.');
        }

        return $this->tx->run(function () use ($actor, $typeName, $capacity) {
            $type = $this->roomTypes->create(trim($typeName), $capacity);
            $this->auditLog->log($actor->userId, 'ROOM_TYPE_CREATE', "إضافة نوع غرفة: {$type->type_name} (السعة: {$capacity})");

            return [
                'room_type_id' => (int) $type->room_type_id,
                'type_name' => $type->type_name,
                'capacity' => (int) $type->capacity,
            ];
        });
    }

    public function createRoom(
        UserDTO $actor,
        string $roomNumber,
        int $floor,
        float $basePrice,
        int $roomTypeId,
        ?int $statusId = null,
    ): RoomDTO {
        $this->permissions->authorize($actor, Permission::ROOMS_MANAGE);

        $cleanNumber = trim($roomNumber);
        if ($cleanNumber === '' || $basePrice < 0) {
            throw new BusinessRuleException('رقم الغرفة مطلوب والسعر الأساسي يجب أن يكون موجباً.');
        }

        if ($this->rooms->roomNumberExists($cleanNumber)) {
            throw new BusinessRuleException("رقم الغرفة '{$cleanNumber}' مسجل مسبقاً.");
        }

        if (! $this->roomTypes->findById($roomTypeId)) {
            throw new EntityNotFoundException('نوع الغرفة المحدد غير موجود.');
        }

        $resolvedStatusId = $statusId ?? (int) $this->roomStatuses->findByCode(RoomStatusCode::AVAILABLE->value)?->status_id;
        if (! $resolvedStatusId) {
            throw new EntityNotFoundException('حالة الغرفة الافتراضية غير موجودة.');
        }

        return $this->tx->run(function () use ($actor, $cleanNumber, $floor, $basePrice, $roomTypeId, $resolvedStatusId) {
            $room = $this->rooms->create([
                'room_number' => $cleanNumber,
                'floor' => $floor,
                'base_price' => $basePrice,
                'room_type_id' => $roomTypeId,
                'status_id' => $resolvedStatusId,
                'managed_by_user_id' => $actor->userId,
            ]);

            $this->auditLog->log($actor->userId, 'ROOM_CREATE', "إضافة الغرفة رقم {$room->room_number} في الطابق {$room->floor}");

            return $this->mapRoomToDto($room);
        });
    }

    public function updateRoom(
        UserDTO $actor,
        int $roomId,
        string $roomNumber,
        int $floor,
        float $basePrice,
        int $roomTypeId,
        int $statusId,
    ): RoomDTO {
        $this->permissions->authorize($actor, Permission::ROOMS_MANAGE);

        $existing = $this->rooms->findById($roomId);
        if (! $existing) {
            throw new EntityNotFoundException('الغرفة غير موجودة.');
        }

        $cleanNumber = trim($roomNumber);
        if ($this->rooms->roomNumberExists($cleanNumber, $roomId)) {
            throw new BusinessRuleException("رقم الغرفة '{$cleanNumber}' مستخدم لغرفة أخرى.");
        }

        return $this->tx->run(function () use ($actor, $roomId, $cleanNumber, $floor, $basePrice, $roomTypeId, $statusId) {
            $room = $this->rooms->update($roomId, [
                'room_number' => $cleanNumber,
                'floor' => $floor,
                'base_price' => $basePrice,
                'room_type_id' => $roomTypeId,
                'status_id' => $statusId,
                'managed_by_user_id' => $actor->userId,
            ]);

            $this->auditLog->log($actor->userId, 'ROOM_UPDATE', "تحديث بيانات الغرفة {$room->room_number} (الحالة: {$room->status?->status_name})");

            return $this->mapRoomToDto($room);
        });
    }

    public function transitionRoomStatus(int $roomId, RoomStatusCode $targetStatus, int $actorUserId, string $reason): Room
    {
        $status = $this->roomStatuses->findByCode($targetStatus->value);
        if (! $status) {
            throw new EntityNotFoundException("حالة الغرفة {$targetStatus->value} غير معرفة في النظام.");
        }

        $room = $this->rooms->updateStatus($roomId, (int) $status->status_id);
        $this->auditLog->log($actorUserId, 'ROOM_STATUS_AUTO_UPDATE', "تحديث حالة الغرفة {$room->room_number} إلى ({$status->status_name}) — {$reason}");

        return $room;
    }

    public function mapRoomToDto(Room $room, ?string $checkInDate = null): RoomDTO
    {
        $resolved = $this->pricing->resolveEffectivePrice($room, $checkInDate);

        return new RoomDTO(
            roomId: (int) $room->room_id,
            roomNumber: $room->room_number,
            floor: (int) $room->floor,
            basePrice: (float) $room->base_price,
            effectivePrice: $resolved['price'],
            activeSeasonName: $resolved['season_name'],
            roomTypeId: (int) $room->room_type_id,
            roomTypeName: $room->roomType?->type_name ?? '',
            capacity: (int) ($room->roomType?->capacity ?? 1),
            statusId: (int) $room->status_id,
            statusCode: $room->status?->status_code ?? '',
            statusName: $room->status?->status_name ?? '',
            statusColor: $room->status?->color ?? '#64748B',
            managedByUserId: (int) $room->managed_by_user_id,
            managedByName: $room->managedBy?->full_name ?? '',
        );
    }
}
