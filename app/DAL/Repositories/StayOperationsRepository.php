<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\StayOperationsRepositoryInterface;
use App\DAL\Models\BookingRoom;
use App\DAL\Models\Inspection;
use App\DAL\Models\RoomTransfer;
use App\DAL\Models\StayExtension;
use Illuminate\Support\Collection;

class StayOperationsRepository implements StayOperationsRepositoryInterface
{
    public function createExtension(array $data): StayExtension
    {
        return StayExtension::query()->create($data);
    }

    public function listExtensions(): Collection
    {
        return StayExtension::query()
            ->with(['bookingRoom.booking.customer', 'bookingRoom.room'])
            ->orderByDesc('extension_id')
            ->get();
    }

    public function createTransfer(array $data): RoomTransfer
    {
        return RoomTransfer::query()->create($data);
    }

    public function listTransfers(): Collection
    {
        return RoomTransfer::query()
            ->with(['bookingRoom.booking.customer', 'bookingRoom.room', 'toRoom'])
            ->orderByDesc('transfer_id')
            ->get();
    }

    public function createInspection(array $data): Inspection
    {
        return Inspection::query()->create($data);
    }

    public function findInspectionByBookingRoomId(int $bookingRoomId): ?Inspection
    {
        return Inspection::query()->where('booking_room_id', $bookingRoomId)->first();
    }

    public function listInspections(): Collection
    {
        return Inspection::query()
            ->with(['bookingRoom.booking.customer', 'bookingRoom.room.status'])
            ->orderByDesc('inspection_id')
            ->get();
    }

    public function findPendingInspectionBookingRooms(): Collection
    {
        return BookingRoom::query()
            ->with(['booking.customer', 'room.status'])
            ->whereDoesntHave('inspection')
            ->whereHas('room.status', fn ($q) => $q->where('status_code', 'CLEANING'))
            ->whereHas('booking', fn ($q) => $q->where('booking_status', 'checked_out'))
            ->orderByDesc('booking_room_id')
            ->get();
    }
}
