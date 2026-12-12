<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Notification;
use Illuminate\Support\Collection;

interface NotificationRepositoryInterface
{
    public function create(array $data): Notification;

    public function listAll(?int $bookingId = null): Collection;

    public function updateDeliveryStatus(int $notificationId, string $status): Notification;
}
