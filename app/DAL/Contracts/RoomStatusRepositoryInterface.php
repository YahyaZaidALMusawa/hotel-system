<?php

namespace App\DAL\Contracts;

use App\DAL\Models\RoomStatus;
use Illuminate\Support\Collection;

interface RoomStatusRepositoryInterface
{
    public function all(): Collection;

    public function findById(int $statusId): ?RoomStatus;

    public function findByCode(string $statusCode): ?RoomStatus;

    public function updateColorAndName(int $statusId, string $statusName, string $color): RoomStatus;
}
