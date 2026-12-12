<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\RoomStatusRepositoryInterface;
use App\DAL\Models\RoomStatus;
use Illuminate\Support\Collection;

class RoomStatusRepository implements RoomStatusRepositoryInterface
{
    public function all(): Collection
    {
        return RoomStatus::query()->orderBy('status_id')->get();
    }

    public function findById(int $statusId): ?RoomStatus
    {
        return RoomStatus::query()->find($statusId);
    }

    public function findByCode(string $statusCode): ?RoomStatus
    {
        return RoomStatus::query()->where('status_code', $statusCode)->first();
    }

    public function updateColorAndName(int $statusId, string $statusName, string $color): RoomStatus
    {
        $status = RoomStatus::query()->findOrFail($statusId);
        $status->update([
            'status_name' => $statusName,
            'color' => $color,
        ]);

        return $status;
    }
}
