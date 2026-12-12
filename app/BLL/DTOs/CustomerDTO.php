<?php

namespace App\BLL\DTOs;

readonly class CustomerDTO
{
    public function __construct(
        public int $customerId,
        public string $fullName,
        public string $phone,
        public string $nationality,
        public string $idNumber,
        public string $idType,
        public int $bookingsCount = 0,
    ) {}
}
