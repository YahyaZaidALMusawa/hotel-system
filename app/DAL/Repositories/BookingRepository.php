<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Models\Booking;
use App\DAL\Models\BookingRoom;
use App\DAL\Models\Companion;
use App\DAL\Models\Contract;
use Illuminate\Support\Collection;

class BookingRepository implements BookingRepositoryInterface
{
    public function search(?string $status = null, ?string $query = null, ?string $fromDate = null, ?string $toDate = null): Collection
    {
        return Booking::query()
            ->with(['customer', 'createdBy', 'bookingRooms.room.roomType', 'contract', 'payments', 'invoice'])
            ->when($status !== null && $status !== '', fn ($q) => $q->where('booking_status', $status))
            ->when($fromDate, fn ($q) => $q->whereDate('booking_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('booking_date', '<=', $toDate))
            ->when($query !== null && trim($query) !== '', function ($q) use ($query) {
                $term = trim($query);
                $q->where(function ($sub) use ($term) {
                    if (is_numeric($term)) {
                        $sub->orWhere('booking_id', (int) $term);
                    }
                    $sub->orWhereHas('customer', function ($cust) use ($term) {
                        $cust->where('full_name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%")
                            ->orWhere('id_number', 'like', "%{$term}%");
                    })->orWhereHas('bookingRooms.room', function ($rm) use ($term) {
                        $rm->where('room_number', 'like', "%{$term}%");
                    });
                });
            })
            ->orderByDesc('booking_id')
            ->get();
    }

    public function findByIdWithDetails(int $bookingId): ?Booking
    {
        return Booking::query()
            ->with([
                'customer',
                'createdBy',
                'companions',
                'bookingRooms.room.roomType',
                'bookingRooms.room.status',
                'bookingRooms.stayExtensions',
                'bookingRooms.roomTransfers.toRoom',
                'bookingRooms.inspection',
                'contract',
                'notifications',
                'serviceInvoices.serviceType',
                'invoice',
                'payments.method',
                'payments.receivedBy',
                'payments.reversalEntries',
                'cancellation.reversalEntries.method',
                'cancellation.reversalEntries.approvedBy',
            ])
            ->find($bookingId);
    }

    public function createBooking(array $data): Booking
    {
        return Booking::query()->create($data);
    }

    public function updateBooking(int $bookingId, array $data): Booking
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $booking->fill($data);
        $booking->save();

        return $booking;
    }

    public function replaceCompanions(int $bookingId, array $companions): void
    {
        Companion::query()->where('booking_id', $bookingId)->delete();
        foreach ($companions as $companion) {
            Companion::query()->create([
                'booking_id' => $bookingId,
                'full_name' => $companion['full_name'],
                'id_number' => $companion['id_number'],
                'relation' => $companion['relation'],
            ]);
        }
    }

    public function addBookingRoom(array $data): BookingRoom
    {
        return BookingRoom::query()->create($data);
    }

    public function findBookingRoomById(int $bookingRoomId): ?BookingRoom
    {
        return BookingRoom::query()
            ->with(['booking.customer', 'room.status', 'room.roomType', 'stayExtensions', 'roomTransfers', 'inspection'])
            ->find($bookingRoomId);
    }

    public function updateBookingRoom(int $bookingRoomId, array $data): BookingRoom
    {
        $bookingRoom = BookingRoom::query()->findOrFail($bookingRoomId);
        $bookingRoom->fill($data);
        $bookingRoom->save();

        return $bookingRoom;
    }

    public function deleteBookingRooms(int $bookingId): void
    {
        BookingRoom::query()->where('booking_id', $bookingId)->delete();
    }

    public function createOrUpdateContract(int $bookingId, string $contractNo, string $contractDate, bool $isSigned): Contract
    {
        return Contract::query()->updateOrCreate(
            ['booking_id' => $bookingId],
            [
                'contract_no' => $contractNo,
                'contract_date' => $contractDate,
                'is_signed' => $isSigned,
            ]
        );
    }

    public function findActiveBookingRoomsByRoomIds(array $roomIds): Collection
    {
        if (empty($roomIds)) {
            return collect();
        }

        return BookingRoom::query()
            ->with(['booking.customer'])
            ->whereIn('room_id', $roomIds)
            ->whereHas('booking', fn ($q) => $q->whereIn('booking_status', ['pending', 'confirmed', 'checked_in']))
            ->orderBy('check_in_date')
            ->get();
    }

    public function todayArrivals(string $date): Collection
    {
        return Booking::query()
            ->with(['customer', 'bookingRooms.room'])
            ->whereIn('booking_status', ['pending', 'confirmed'])
            ->whereHas('bookingRooms', fn ($q) => $q->whereDate('check_in_date', $date))
            ->get();
    }

    public function todayDepartures(string $date): Collection
    {
        return Booking::query()
            ->with(['customer', 'bookingRooms.room'])
            ->where('booking_status', 'checked_in')
            ->whereHas('bookingRooms', fn ($q) => $q->whereDate('check_out_date', $date))
            ->get();
    }
}
