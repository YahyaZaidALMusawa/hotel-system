<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\SeasonRepositoryInterface;
use App\DAL\Models\Season;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SeasonRepository implements SeasonRepositoryInterface
{
    public function allWithPrices(): Collection
    {
        return Season::query()
            ->with(['rooms.roomType'])
            ->orderBy('start_date')
            ->get();
    }

    public function findById(int $seasonId): ?Season
    {
        return Season::query()->with('rooms')->find($seasonId);
    }

    public function create(array $data): Season
    {
        return Season::query()->create($data);
    }

    public function update(int $seasonId, array $data): Season
    {
        $season = Season::query()->findOrFail($seasonId);
        $season->update($data);

        return $season;
    }

    public function findActiveSeasonForDate(string $date): ?Season
    {
        return Season::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderByDesc('season_id')
            ->first();
    }

    public function upsertRoomSeasonalPrice(int $roomId, int $seasonId, float $seasonalPrice): void
    {
        $exists = DB::table('room_season_prices')
            ->where('room_id', $roomId)
            ->where('season_id', $seasonId)
            ->exists();

        if ($exists) {
            DB::table('room_season_prices')
                ->where('room_id', $roomId)
                ->where('season_id', $seasonId)
                ->update([
                    'seasonal_price' => $seasonalPrice,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('room_season_prices')->insert([
                'room_id' => $roomId,
                'season_id' => $seasonId,
                'seasonal_price' => $seasonalPrice,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function getSeasonalPriceForRoom(int $roomId, int $seasonId): ?float
    {
        $price = DB::table('room_season_prices')
            ->where('room_id', $roomId)
            ->where('season_id', $seasonId)
            ->value('seasonal_price');

        return $price !== null ? (float) $price : null;
    }
}
