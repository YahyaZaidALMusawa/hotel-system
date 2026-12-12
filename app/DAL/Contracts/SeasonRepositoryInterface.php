<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Season;
use Illuminate\Support\Collection;

interface SeasonRepositoryInterface
{
    public function allWithPrices(): Collection;

    public function findById(int $seasonId): ?Season;

    public function create(array $data): Season;

    public function update(int $seasonId, array $data): Season;

    public function findActiveSeasonForDate(string $date): ?Season;

    public function upsertRoomSeasonalPrice(int $roomId, int $seasonId, float $seasonalPrice): void;

    public function getSeasonalPriceForRoom(int $roomId, int $seasonId): ?float;
}
