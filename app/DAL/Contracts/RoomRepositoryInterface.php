<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Room;
use Illuminate\Support\Collection;

interface RoomRepositoryInterface
{
    public function allWithRelations(?int $floor = null, ?int $roomTypeId = null, ?string $statusCode = null, ?string $search = null): Collection;

    public function findById(int $roomId): ?Room;

    public function roomNumberExists(string $roomNumber, ?int $excludeRoomId = null): bool;

    public function create(array $data): Room;

    public function update(int $roomId, array $data): Room;

    public function updateStatus(int $roomId, int $statusId): Room;

    public function findAvailableRoomsForPeriod(string $checkInDate, string $checkOutDate, ?int $roomTypeId = null): Collection;

    public function isRoomAvailableForPeriod(int $roomId, string $checkInDate, string $checkOutDate, ?int $ignoreBookingRoomId = null): bool;

    public function statusCounts(): Collection;

    public function distinctFloors(): Collection;
}
