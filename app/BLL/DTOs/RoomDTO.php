<?php

namespace App\BLL\DTOs;

readonly class RoomDTO
{
    public function __construct(
        public int $roomId,
        public string $roomNumber,
        public int $floor,
        public float $basePrice,
        public float $effectivePrice,
        public ?string $activeSeasonName,
        public int $roomTypeId,
        public string $roomTypeName,
        public int $capacity,
        public int $statusId,
        public string $statusCode,
        public string $statusName,
        public string $statusColor,
        public int $managedByUserId,
        public string $managedByName,
        public ?int $activeBookingId = null,
        public ?string $activeGuestName = null,
        public ?string $activeCheckOut = null,
    ) {}
}
