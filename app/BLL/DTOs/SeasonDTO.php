<?php

namespace App\BLL\DTOs;

readonly class SeasonDTO
{
    /** @param array<array{room_id: int, room_number: string, room_type: string, base_price: float, seasonal_price: float}> $roomPrices */
    public function __construct(
        public int $seasonId,
        public string $seasonName,
        public string $startDate,
        public string $endDate,
        public string $priceType,
        public array $roomPrices = [],
    ) {}
}
