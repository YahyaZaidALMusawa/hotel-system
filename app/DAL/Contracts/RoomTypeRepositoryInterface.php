<?php

namespace App\DAL\Contracts;

use App\DAL\Models\RoomType;
use Illuminate\Support\Collection;

interface RoomTypeRepositoryInterface
{
    public function all(): Collection;

    public function findById(int $roomTypeId): ?RoomType;

    public function create(string $typeName, int $capacity): RoomType;

    public function update(int $roomTypeId, string $typeName, int $capacity): RoomType;
}
