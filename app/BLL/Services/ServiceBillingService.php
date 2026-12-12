<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BillingRepositoryInterface;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use Carbon\Carbon;

class ServiceBillingService
{
    public function __construct(
        private readonly BillingRepositoryInterface $billing,
        private readonly BookingRepositoryInterface $bookings,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listServiceTypes(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->billing->listServiceTypes()->map(fn ($t) => [
            'service_type_id' => (int) $t->service_type_id,
            'service_name' => $t->service_name,
        ])->all();
    }

    public function createServiceType(UserDTO $actor, string $serviceName): array
    {
        $this->permissions->authorize($actor, Permission::SERVICES_MANAGE);

        if (trim($serviceName) === '') {
            throw new BusinessRuleException('اسم نوع الخدمة مطلوب.');
        }

        return $this->tx->run(function () use ($actor, $serviceName) {
            $type = $this->billing->createServiceType(trim($serviceName));
            $this->auditLog->log($actor->userId, 'SERVICE_TYPE_CREATE', "إضافة نوع خدمة خارجية: {$type->service_name}");

            return [
                'service_type_id' => (int) $type->service_type_id,
                'service_name' => $type->service_name,
            ];
        });
    }

    public function listServiceInvoices(UserDTO $actor, ?int $bookingId = null, ?bool $isSettled = null): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->billing->listServiceInvoices($bookingId, $isSettled)->map(fn ($inv) => [
            'service_inv_id' => (int) $inv->service_inv_id,
            'external_inv_no' => $inv->external_inv_no,
            'invoice_date' => $inv->invoice_date->format('Y-m-d'),
            'amount' => (float) $inv->amount,
            'is_settled' => (bool) $inv->is_settled,
            'booking_id' => (int) $inv->booking_id,
            'customer_name' => $inv->booking?->customer?->full_name ?? '',
            'service_type_id' => (int) $inv->service_type_id,
            'service_name' => $inv->serviceType?->service_name ?? '',
        ])->all();
    }

    public function addServiceInvoice(
        UserDTO $actor,
        int $bookingId,
        int $serviceTypeId,
        string $externalInvNo,
        float $amount,
        bool $isSettled = false,
        ?string $invoiceDate = null,
    ): array {
        $this->permissions->authorize($actor, Permission::SERVICES_MANAGE);

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        if (! in_array($booking->booking_status, [BookingStatus::CONFIRMED->value, BookingStatus::CHECKED_IN->value], true)) {
            throw new BusinessRuleException('لا يمكن إضافة فواتير خدمات إلا لحجز مؤكد أو مقيم.');
        }

        if (! $this->billing->findServiceTypeById($serviceTypeId)) {
            throw new EntityNotFoundException('نوع الخدمة المحدد غير موجود.');
        }

        if ($amount <= 0) {
            throw new BusinessRuleException('مبلغ فاتورة الخدمة يجب أن يكون أكبر من صفر.');
        }

        return $this->tx->run(function () use ($actor, $bookingId, $serviceTypeId, $externalInvNo, $amount, $isSettled, $invoiceDate) {
            $inv = $this->billing->createServiceInvoice([
                'external_inv_no' => trim($externalInvNo),
                'invoice_date' => $invoiceDate ? Carbon::parse($invoiceDate)->toDateString() : Carbon::today()->toDateString(),
                'amount' => round($amount, 2),
                'is_settled' => $isSettled,
                'booking_id' => $bookingId,
                'service_type_id' => $serviceTypeId,
            ]);

            $this->auditLog->log(
                $actor->userId,
                'SERVICE_INVOICE_CREATE',
                "إضافة فاتورة خدمة ({$inv->serviceType?->service_name}) رقم {$inv->external_inv_no} بمبلغ {$inv->amount} للحجز #{$bookingId}"
            );

            return [
                'service_inv_id' => (int) $inv->service_inv_id,
                'external_inv_no' => $inv->external_inv_no,
                'amount' => (float) $inv->amount,
                'is_settled' => (bool) $inv->is_settled,
            ];
        });
    }

    public function settleServiceInvoice(UserDTO $actor, int $serviceInvId): array
    {
        $this->permissions->authorize($actor, Permission::SERVICES_MANAGE);

        $inv = $this->billing->findServiceInvoiceById($serviceInvId);
        if (! $inv) {
            throw new EntityNotFoundException('فاتورة الخدمة غير موجودة.');
        }

        if ($inv->is_settled) {
            throw new BusinessRuleException('فاتورة الخدمة مسددة مسبقاً.');
        }

        return $this->tx->run(function () use ($actor, $serviceInvId) {
            $updated = $this->billing->markServiceInvoiceSettled($serviceInvId);
            $this->auditLog->log(
                $actor->userId,
                'SERVICE_INVOICE_SETTLE',
                "تسوية فاتورة الخدمة رقم {$updated->external_inv_no} للحجز #{$updated->booking_id}"
            );

            return [
                'service_inv_id' => (int) $updated->service_inv_id,
                'is_settled' => true,
            ];
        });
    }
}
