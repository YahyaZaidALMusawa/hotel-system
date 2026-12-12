<?php

namespace App\BLL\DTOs;

readonly class NotificationDTO
{
    public function __construct(
        public int $notificationId,
        public string $notificationDate,
        public string $notificationContent,
        public string $channel,
        public string $deliveryStatus,
        public int $bookingId,
        public string $customerName,
        public string $customerPhone,
    ) {}
}
