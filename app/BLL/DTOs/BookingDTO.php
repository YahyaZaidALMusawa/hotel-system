<?php

namespace App\BLL\DTOs;

readonly class BookingDTO
{
    public function __construct(
        public int $bookingId,
        public string $bookingDate,
        public string $bookingStatus,
        public string $bookingStatusLabel,
        public ?string $specialRequests,
        public float $discountAmount,
        public int $durationNights,
        public int $customerId,
        public string $customerName,
        public string $customerPhone,
        public string $customerIdNumber,
        public int $createdByUserId,
        public string $createdByName,
        public array $rooms,
        public array $companions,
        public ?array $contract,
        public float $roomChargesTotal,
        public float $servicesTotal,
        public float $damageTotal,
        public float $grossTotal,
        public float $netPaid,
        public float $balanceDue,
        public int $unsettledServicesCount,
    ) {}
}
