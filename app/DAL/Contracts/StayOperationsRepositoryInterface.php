<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Inspection;
use App\DAL\Models\RoomTransfer;
use App\DAL\Models\StayExtension;
use Illuminate\Support\Collection;

interface StayOperationsRepositoryInterface
{
    public function createExtension(array $data): StayExtension;

    public function listExtensions(): Collection;

    public function createTransfer(array $data): RoomTransfer;

    public function listTransfers(): Collection;

    public function createInspection(array $data): Inspection;

    public function findInspectionByBookingRoomId(int $bookingRoomId): ?Inspection;

    public function listInspections(): Collection;

    public function findPendingInspectionBookingRooms(): Collection;
}
