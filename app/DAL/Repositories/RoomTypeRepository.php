<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\RoomTypeRepositoryInterface;
use App\DAL\Models\RoomType;
use Illuminate\Support\Collection;

class RoomTypeRepository implements RoomTypeRepositoryInterface
{
    public function all(): Collection
    {
        return RoomType::query()->orderBy('room_type_id')->get();
    }

    public function findById(int $roomTypeId): ?RoomType
    {
        return RoomType::query()->find($roomTypeId);
    }

    public function create(string $typeName, int $capacity): RoomType
    {
        return RoomType::query()->create([
            'type_name' => $typeName,
            'capacity' => $capacity,
        ]);
    }

    public function update(int $roomTypeId, string $typeName, int $capacity): RoomType
    {
        $type = RoomType::query()->findOrFail($roomTypeId);
        $type->update([
            'type_name' => $typeName,
            'capacity' => $capacity,
        ]);

        return $type;
    }
}
