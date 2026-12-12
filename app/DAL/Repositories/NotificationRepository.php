<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\NotificationRepositoryInterface;
use App\DAL\Models\Notification;
use Illuminate\Support\Collection;

class NotificationRepository implements NotificationRepositoryInterface
{
    public function create(array $data): Notification
    {
        return Notification::query()->create($data);
    }

    public function listAll(?int $bookingId = null): Collection
    {
        return Notification::query()
            ->with('booking.customer')
            ->when($bookingId !== null, fn ($q) => $q->where('booking_id', $bookingId))
            ->orderByDesc('notification_date')
            ->orderByDesc('notification_id')
            ->get();
    }

    public function updateDeliveryStatus(int $notificationId, string $status): Notification
    {
        $notification = Notification::query()->findOrFail($notificationId);
        $notification->delivery_status = $status;
        $notification->save();

        return $notification;
    }
}
