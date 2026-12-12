<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoomRepository implements RoomRepositoryInterface
{
    public function allWithRelations(?int $floor = null, ?int $roomTypeId = null, ?string $statusCode = null, ?string $search = null): Collection
    {
        return Room::query()
            ->with(['roomType', 'status', 'managedBy', 'seasons'])
            ->when($floor !== null, fn ($q) => $q->where('floor', $floor))
            ->when($roomTypeId !== null, fn ($q) => $q->where('room_type_id', $roomTypeId))
            ->when($statusCode !== null && $statusCode !== '', fn ($q) => $q->whereHas('status', fn ($sq) => $sq->where('status_code', $statusCode)))
            ->when($search !== null && trim($search) !== '', function ($q) use ($search) {
                $term = trim($search);
                $q->where(function ($sub) use ($term) {
                    $sub->where('room_number', 'like', "%{$term}%")
                        ->orWhereHas('bookingRooms', function ($br) use ($term) {
                            $br->whereHas('booking', function ($bk) use ($term) {
                                $bk->whereIn('booking_status', ['pending', 'confirmed', 'checked_in'])
                                    ->whereHas('customer', function ($cust) use ($term) {
                                        $cust->where('full_name', 'like', "%{$term}%")
                                            ->orWhere('phone', 'like', "%{$term}%");
                                    });
                            });
                        });
                });
            })
            ->orderByDesc('floor')
            ->orderBy('room_number')
            ->get();
    }

    public function findById(int $roomId): ?Room
    {
        return Room::query()
            ->with(['roomType', 'status', 'managedBy', 'seasons'])
            ->find($roomId);
    }

    public function roomNumberExists(string $roomNumber, ?int $excludeRoomId = null): bool
    {
        return Room::query()
            ->where('room_number', $roomNumber)
            ->when($excludeRoomId !== null, fn ($q) => $q->where('room_id', '!=', $excludeRoomId))
            ->exists();
    }

    public function create(array $data): Room
    {
        return Room::query()->create($data)->load(['roomType', 'status', 'managedBy']);
    }

    public function update(int $roomId, array $data): Room
    {
        $room = Room::query()->findOrFail($roomId);
        $room->fill($data);
        $room->save();

        return $room->load(['roomType', 'status', 'managedBy']);
    }

    public function updateStatus(int $roomId, int $statusId): Room
    {
        $room = Room::query()->findOrFail($roomId);
        $room->status_id = $statusId;
        $room->save();

        return $room->load(['roomType', 'status']);
    }

    public function findAvailableRoomsForPeriod(string $checkInDate, string $checkOutDate, ?int $roomTypeId = null): Collection
    {
        return Room::query()
            ->with(['roomType', 'status', 'seasons'])
            ->whereHas('status', fn ($q) => $q->whereNotIn('status_code', ['MAINTENANCE', 'OUT_OF_SERVICE']))
            ->when($roomTypeId !== null, fn ($q) => $q->where('room_type_id', $roomTypeId))
            ->whereDoesntHave('bookingRooms', function ($q) use ($checkInDate, $checkOutDate) {
                $q->where('check_in_date', '<', $checkOutDate)
                    ->where('check_out_date', '>', $checkInDate)
                    ->whereHas('booking', fn ($bk) => $bk->whereIn('booking_status', ['pending', 'confirmed', 'checked_in']));
            })
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();
    }

    public function isRoomAvailableForPeriod(int $roomId, string $checkInDate, string $checkOutDate, ?int $ignoreBookingRoomId = null): bool
    {
        $hasOverlap = DB::table('booking_rooms')
            ->join('bookings', 'bookings.booking_id', '=', 'booking_rooms.booking_id')
            ->where('booking_rooms.room_id', $roomId)
            ->when($ignoreBookingRoomId !== null, fn ($q) => $q->where('booking_rooms.booking_room_id', '!=', $ignoreBookingRoomId))
            ->whereIn('bookings.booking_status', ['pending', 'confirmed', 'checked_in'])
            ->where('booking_rooms.check_in_date', '<', $checkOutDate)
            ->where('booking_rooms.check_out_date', '>', $checkInDate)
            ->exists();

        return ! $hasOverlap;
    }

    public function statusCounts(): Collection
    {
        return DB::table('room_statuses')
            ->leftJoin('rooms', 'rooms.status_id', '=', 'room_statuses.status_id')
            ->select(
                'room_statuses.status_id',
                'room_statuses.status_code',
                'room_statuses.status_name',
                'room_statuses.color',
                DB::raw('COUNT(rooms.room_id) as total')
            )
            ->groupBy('room_statuses.status_id', 'room_statuses.status_code', 'room_statuses.status_name', 'room_statuses.color')
            ->orderBy('room_statuses.status_id')
            ->get();
    }

    public function distinctFloors(): Collection
    {
        return Room::query()
            ->select('floor')
            ->distinct()
            ->orderByDesc('floor')
            ->pluck('floor');
    }
}
