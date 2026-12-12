<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\PaymentStatus;
use App\BLL\Enums\PaymentType;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\PaymentRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use Carbon\Carbon;

class PaymentService
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly BookingRepositoryInterface $bookings,
        private readonly BookingService $bookingService,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listPaymentMethods(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->payments->listMethods()->map(fn ($m) => [
            'method_id' => (int) $m->method_id,
            'method_name' => $m->method_name,
            'provider_name' => $m->provider_name,
        ])->all();
    }

    public function listPayments(UserDTO $actor, ?int $bookingId = null): array
    {
        $this->permissions->authorize($actor, Permission::INVOICES_VIEW);

        return $this->payments->listPayments($bookingId)->map(function ($p) {
            $reversedAmount = (float) $p->reversalEntries->sum('amount');
            $typeEnum = PaymentType::tryFrom($p->payment_type);

            return [
                'payment_id' => (int) $p->payment_id,
                'receipt_no' => $p->receipt_no,
                'payment_date' => $p->payment_date->format('Y-m-d H:i'),
                'amount' => (float) $p->amount,
                'reversed_amount' => round($reversedAmount, 2),
                'remaining_reversible' => max(0.0, round((float) $p->amount - $reversedAmount, 2)),
                'payment_type' => $p->payment_type,
                'payment_type_label' => $typeEnum?->labelAr() ?? $p->payment_type,
                'status' => $p->status,
                'booking_id' => (int) $p->booking_id,
                'customer_name' => $p->booking?->customer?->full_name ?? '',
                'method_id' => (int) $p->method_id,
                'method_name' => $p->method?->method_name ?? '',
                'received_by_name' => $p->receivedBy?->full_name ?? '',
            ];
        })->all();
    }

    public function recordPayment(
        UserDTO $actor,
        int $bookingId,
        int $methodId,
        float $amount,
        PaymentType $paymentType,
    ): array {
        $this->permissions->authorize($actor, Permission::PAYMENTS_RECEIVE);

        if ($amount <= 0) {
            throw new BusinessRuleException('مبلغ الدفعة يجب أن يكون أكبر من صفر.');
        }

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        if ($booking->booking_status === BookingStatus::CANCELLED->value) {
            throw new BusinessRuleException('لا يمكن تسجيل دفعة لحجز ملغى.');
        }

        if (! $this->payments->findMethodById($methodId)) {
            throw new EntityNotFoundException('طريقة الدفع المحددة غير موجودة.');
        }

        $summary = $this->bookingService->mapToDto($booking);
        if ($amount > ($summary->balanceDue + 0.01)) {
            throw new BusinessRuleException("المبلغ المدخل ({$amount}) يتجاوز الرصيد المتبقي على الحجز ({$summary->balanceDue}).");
        }

        return $this->tx->run(function () use ($actor, $booking, $methodId, $amount, $paymentType) {
            $seq = $this->payments->nextPaymentSequence();
            $receiptNo = sprintf('REC-%s-%05d', Carbon::now()->format('Y'), $seq);

            $payment = $this->payments->createPayment([
                'receipt_no' => $receiptNo,
                'payment_date' => Carbon::now(),
                'amount' => round($amount, 2),
                'payment_type' => $paymentType->value,
                'status' => PaymentStatus::COMPLETED->value,
                'booking_id' => $booking->booking_id,
                'method_id' => $methodId,
                'received_by_user_id' => $actor->userId,
            ]);

            if ($booking->booking_status === BookingStatus::PENDING->value) {
                $this->bookings->updateBooking((int) $booking->booking_id, [
                    'booking_status' => BookingStatus::CONFIRMED->value,
                ]);
            }

            $this->auditLog->log(
                $actor->userId,
                'PAYMENT_RECEIVE',
                "استلام دفعة ({$paymentType->labelAr()}) بإيصال {$receiptNo} بمبلغ {$payment->amount} للحجز #{$booking->booking_id}"
            );

            return [
                'payment_id' => (int) $payment->payment_id,
                'receipt_no' => $payment->receipt_no,
                'amount' => (float) $payment->amount,
                'payment_type' => $payment->payment_type,
            ];
        });
    }
}
