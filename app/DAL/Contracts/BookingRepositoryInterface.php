<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Booking;
use App\DAL\Models\BookingRoom;
use App\DAL\Models\Contract;
use Illuminate\Support\Collection;

interface BookingRepositoryInterface
{
    public function search(?string $status = null, ?string $query = null, ?string $fromDate = null, ?string $toDate = null): Collection;

    public function findByIdWithDetails(int $bookingId): ?Booking;

    public function createBooking(array $data): Booking;

    public function updateBooking(int $bookingId, array $data): Booking;

    public function replaceCompanions(int $bookingId, array $companions): void;

    public function addBookingRoom(array $data): BookingRoom;

    public function findBookingRoomById(int $bookingRoomId): ?BookingRoom;

    public function updateBookingRoom(int $bookingRoomId, array $data): BookingRoom;

    public function deleteBookingRooms(int $bookingId): void;

    public function createOrUpdateContract(int $bookingId, string $contractNo, string $contractDate, bool $isSigned): Contract;

    public function findActiveBookingRoomsByRoomIds(array $roomIds): Collection;

    public function todayArrivals(string $date): Collection;

    public function todayDepartures(string $date): Collection;
}
