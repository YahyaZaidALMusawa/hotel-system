<?php

namespace App\BLL\Services;

use App\BLL\DTOs\RoomDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Models\Room;

class RoomRackService
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly BookingRepositoryInterface $bookings,
        private readonly RoomManagementService $roomManagement,
        private readonly SeasonPricingService $pricing,
        private readonly PermissionService $permissions,
    ) {}

    /**
     * Build full Room Rack board grouped by floor with live occupancy and status counts.
     *
     * @return array{
     *     floors: array<int, array<RoomDTO>>,
     *     available_floors: array<int>,
     *     status_summary: array<array{status_id: int, status_code: string, status_name: string, color: string, total: int}>,
     *     total_rooms: int,
     *     occupied_count: int,
     *     occupancy_rate: float
     * }
     */
    public function getBoard(
        UserDTO $actor,
        ?int $floor = null,
        ?int $roomTypeId = null,
        ?string $statusCode = null,
        ?string $search = null,
    ): array {
        $this->permissions->authorize($actor, Permission::ROOMS_VIEW);

        $roomModels = $this->rooms->allWithRelations($floor, $roomTypeId, $statusCode, $search);
        $roomIds = $roomModels->pluck('room_id')->map(fn ($id) => (int) $id)->all();
        $activeBookingRooms = $this->bookings->findActiveBookingRoomsByRoomIds($roomIds)
            ->groupBy('room_id');

        $groupedByFloor = [];
        foreach ($roomModels as $room) {
            /** @var Room $room */
            $baseDto = $this->roomManagement->mapRoomToDto($room);
            $activeRow = $activeBookingRooms->get($room->room_id)?->first();

            $dto = new RoomDTO(
                roomId: $baseDto->roomId,
                roomNumber: $baseDto->roomNumber,
                floor: $baseDto->floor,
                basePrice: $baseDto->basePrice,
                effectivePrice: $baseDto->effectivePrice,
                activeSeasonName: $baseDto->activeSeasonName,
                roomTypeId: $baseDto->roomTypeId,
                roomTypeName: $baseDto->roomTypeName,
                capacity: $baseDto->capacity,
                statusId: $baseDto->statusId,
                statusCode: $baseDto->statusCode,
                statusName: $baseDto->statusName,
                statusColor: $baseDto->statusColor,
                managedByUserId: $baseDto->managedByUserId,
                managedByName: $baseDto->managedByName,
                activeBookingId: $activeRow ? (int) $activeRow->booking_id : null,
                activeGuestName: $activeRow?->booking?->customer?->full_name,
                activeCheckOut: $activeRow?->check_out_date?->format('Y-m-d'),
            );

            $groupedByFloor[$dto->floor][] = $dto;
        }

        $statusSummary = $this->rooms->statusCounts()->map(fn ($row) => [
            'status_id' => (int) $row->status_id,
            'status_code' => $row->status_code,
            'status_name' => $row->status_name,
            'color' => $row->color,
            'total' => (int) $row->total,
        ])->all();

        $totalRooms = array_sum(array_column($statusSummary, 'total'));
        $occupiedCount = 0;
        foreach ($statusSummary as $s) {
            if ($s['status_code'] === RoomStatusCode::OCCUPIED->value) {
                $occupiedCount = $s['total'];
            }
        }

        $occupancyRate = $totalRooms > 0 ? round(($occupiedCount / $totalRooms) * 100, 1) : 0.0;

        return [
            'floors' => $groupedByFloor,
            'available_floors' => $this->rooms->distinctFloors()->map(fn ($f) => (int) $f)->all(),
            'status_summary' => $statusSummary,
            'total_rooms' => $totalRooms,
            'occupied_count' => $occupiedCount,
            'occupancy_rate' => $occupancyRate,
        ];
    }

    /** @return array<RoomDTO> */
    public function findAvailableRooms(UserDTO $actor, string $checkInDate, string $checkOutDate, ?int $roomTypeId = null): array
    {
        $this->permissions->authorize($actor, Permission::ROOMS_VIEW);

        return $this->rooms
            ->findAvailableRoomsForPeriod($checkInDate, $checkOutDate, $roomTypeId)
            ->map(function (Room $room) use ($checkInDate) {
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
                    statusColor: $room->status?->color ?? '#10B981',
                    managedByUserId: (int) $room->managed_by_user_id,
                    managedByName: $room->managedBy?->full_name ?? '',
                );
            })
            ->all();
    }
}
