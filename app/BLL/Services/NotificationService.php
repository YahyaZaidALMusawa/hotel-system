<?php

namespace App\BLL\Services;

use App\BLL\DTOs\NotificationDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\DeliveryStatus;
use App\BLL\Enums\NotificationChannel;
use App\BLL\Enums\Permission;
use App\DAL\Contracts\NotificationRepositoryInterface;
use App\DAL\Models\Notification;
use Carbon\Carbon;

class NotificationService
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return array<NotificationDTO> */
    public function list(UserDTO $actor, ?int $bookingId = null): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->notifications
            ->listAll($bookingId)
            ->map(fn (Notification $n) => $this->toDto($n))
            ->all();
    }

    public function sendForBooking(
        int $bookingId,
        string $content,
        NotificationChannel $channel = NotificationChannel::WHATSAPP,
        ?int $actorUserId = null,
    ): NotificationDTO {
        // In production this dispatches to SMS/WhatsApp/Email gateway; here we record delivery cleanly.
        $notification = $this->notifications->create([
            'booking_id' => $bookingId,
            'notification_date' => Carbon::now(),
            'notification_content' => $content,
            'channel' => $channel->value,
            'delivery_status' => DeliveryStatus::DELIVERED->value,
        ]);

        if ($actorUserId !== null) {
            $this->auditLog->log($actorUserId, 'NOTIFICATION_SEND', "إرسال إشعار ({$channel->value}) للحجز #{$bookingId}");
        }

        return $this->toDto($notification->loadMissing('booking.customer'));
    }

    private function toDto(Notification $n): NotificationDTO
    {
        return new NotificationDTO(
            notificationId: (int) $n->notification_id,
            notificationDate: $n->notification_date->format('Y-m-d H:i'),
            notificationContent: $n->notification_content,
            channel: $n->channel,
            deliveryStatus: $n->delivery_status,
            bookingId: (int) $n->booking_id,
            customerName: $n->booking?->customer?->full_name ?? '',
            customerPhone: $n->booking?->customer?->phone ?? '',
        );
    }
}
