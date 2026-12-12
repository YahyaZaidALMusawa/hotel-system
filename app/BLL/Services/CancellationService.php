<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\CancelChannel;
use App\BLL\Enums\NotificationChannel;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\CancellationRepositoryInterface;
use App\DAL\Contracts\PaymentRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use Carbon\Carbon;

class CancellationService
{
    public function __construct(
        private readonly CancellationRepositoryInterface $cancellations,
        private readonly BookingRepositoryInterface $bookings,
        private readonly PaymentRepositoryInterface $payments,
        private readonly BookingService $bookingService,
        private readonly RoomManagementService $roomManagement,
        private readonly NotificationService $notifications,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listCancellations(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->cancellations->listCancellations()->map(function ($c) {
            $reversedTotal = (float) $c->reversalEntries->sum('amount');

            return [
                'cancel_id' => (int) $c->cancel_id,
                'cancel_date' => $c->cancel_date->format('Y-m-d H:i'),
                'cancel_channel' => $c->cancel_channel,
                'booking_stage' => $c->booking_stage,
                'reason' => $c->reason,
                'refund_amount' => (float) $c->refund_amount,
                'reversed_total' => round($reversedTotal, 2),
                'remaining_refund' => max(0.0, round((float) $c->refund_amount - $reversedTotal, 2)),
                'booking_id' => (int) $c->booking_id,
                'customer_name' => $c->booking?->customer?->full_name ?? '',
                'payments' => $c->booking?->payments->map(fn ($p) => [
                    'payment_id' => (int) $p->payment_id,
                    'receipt_no' => $p->receipt_no,
                    'amount' => (float) $p->amount,
                    'method_id' => (int) $p->method_id,
                    'method_name' => $p->method?->method_name ?? '',
                ])->all() ?? [],
                'reversals' => $c->reversalEntries->map(fn ($r) => [
                    'reversal_id' => (int) $r->reversal_id,
                    'reversal_date' => $r->reversal_date->format('Y-m-d H:i'),
                    'amount' => (float) $r->amount,
                    'reason' => $r->reason,
                    'method_name' => $r->method?->method_name ?? '',
                    'approved_by_name' => $r->approvedBy?->full_name ?? '',
                ])->all(),
            ];
        })->all();
    }

    public function listReversalEntries(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::INVOICES_VIEW);

        return $this->cancellations->listReversalEntries()->map(fn ($r) => [
            'reversal_id' => (int) $r->reversal_id,
            'reversal_date' => $r->reversal_date->format('Y-m-d H:i'),
            'amount' => (float) $r->amount,
            'reason' => $r->reason,
            'cancel_id' => (int) $r->cancel_id,
            'booking_id' => (int) ($r->cancellation?->booking_id ?? 0),
            'customer_name' => $r->cancellation?->booking?->customer?->full_name ?? '',
            'receipt_no' => $r->payment?->receipt_no ?? '',
            'method_name' => $r->method?->method_name ?? '',
            'approved_by_name' => $r->approvedBy?->full_name ?? '',
        ])->all();
    }

    /**
     * Cancel a booking, compute refund_amount by booking stage, release reserved rooms to AVAILABLE,
     * send cancellation notification, and write audit log.
     */
    public function cancelBooking(
        UserDTO $actor,
        int $bookingId,
        CancelChannel $channel,
        string $reason,
    ): array {
        $this->permissions->authorize($actor, Permission::BOOKINGS_CANCEL);

        if (trim($reason) === '') {
            throw new BusinessRuleException('يجب كتابة سبب إلغاء الحجز.');
        }

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        if ($this->cancellations->findByBookingId($bookingId)) {
            throw new BusinessRuleException('تم تسجيل إلغاء لهذا الحجز مسبقاً.');
        }

        if (in_array($booking->booking_status, [BookingStatus::CHECKED_IN->value, BookingStatus::CHECKED_OUT->value, BookingStatus::CANCELLED->value], true)) {
            throw new BusinessRuleException('لا يمكن إلغاء حجز تم تسجيل وصوله أو مغادرته أو ملغى مسبقاً.');
        }

        $summary = $this->bookingService->mapToDto($booking);
        $stage = $booking->booking_status;
        $refundAmount = $this->calculateRefundByStage($booking, $summary->netPaid, $stage);

        return $this->tx->run(function () use ($actor, $booking, $channel, $reason, $stage, $refundAmount) {
            $cancellation = $this->cancellations->createCancellation([
                'cancel_date' => Carbon::now(),
                'cancel_channel' => $channel->value,
                'booking_stage' => $stage,
                'reason' => trim($reason),
                'refund_amount' => $refundAmount,
                'booking_id' => $booking->booking_id,
            ]);

            $this->bookings->updateBooking((int) $booking->booking_id, [
                'booking_status' => BookingStatus::CANCELLED->value,
            ]);

            foreach ($booking->bookingRooms as $br) {
                if ($br->room?->status?->status_code === RoomStatusCode::RESERVED->value) {
                    $this->roomManagement->transitionRoomStatus(
                        (int) $br->room_id,
                        RoomStatusCode::AVAILABLE,
                        $actor->userId,
                        "إلغاء الحجز #{$booking->booking_id}"
                    );
                }
            }

            $this->notifications->sendForBooking(
                (int) $booking->booking_id,
                "تم إلغاء الحجز رقم #{$booking->booking_id}. مبلغ الاسترداد المستحق: {$refundAmount}.",
                NotificationChannel::WHATSAPP,
                $actor->userId
            );

            $this->auditLog->log(
                $actor->userId,
                'BOOKING_CANCEL',
                "إلغاء الحجز #{$booking->booking_id} (المرحلة: {$stage}، الاسترداد المحسوب: {$refundAmount})"
            );

            return [
                'cancel_id' => (int) $cancellation->cancel_id,
                'booking_stage' => $stage,
                'refund_amount' => $refundAmount,
            ];
        });
    }

    /**
     * Execute refund via an approved Reversal Entry linked to the Cancellation and original Payment.
     */
    public function approveReversalEntry(
        UserDTO $actor,
        int $cancelId,
        int $paymentId,
        int $methodId,
        float $amount,
        string $reason,
    ): array {
        $this->permissions->authorize($actor, Permission::REVERSALS_APPROVE);

        if ($amount <= 0) {
            throw new BusinessRuleException('مبلغ القيد المعاكس يجب أن يكون أكبر من صفر.');
        }

        if (trim($reason) === '') {
            throw new BusinessRuleException('سبب القيد المعاكس مطلوب.');
        }

        $cancellation = $this->cancellations->findById($cancelId);
        if (! $cancellation) {
            throw new EntityNotFoundException('سجل الإلغاء غير موجود.');
        }

        $payment = $this->payments->findById($paymentId);
        if (! $payment || (int) $payment->booking_id !== (int) $cancellation->booking_id) {
            throw new BusinessRuleException('الدفعة المحددة لا تتبع لنفس الحجز الملغى.');
        }

        if (! $this->payments->findMethodById($methodId)) {
            throw new EntityNotFoundException('طريقة الاسترداد المحددة غير موجودة.');
        }

        $alreadyReversedOnPayment = (float) $payment->reversalEntries->sum('amount');
        $availableOnPayment = round((float) $payment->amount - $alreadyReversedOnPayment, 2);
        if ($amount > ($availableOnPayment + 0.01)) {
            throw new BusinessRuleException("المبلغ يتجاوز المتاح للاسترداد من الإيصال {$payment->receipt_no} ({$availableOnPayment}).");
        }

        $alreadyRefundedForCancel = (float) $cancellation->reversalEntries->sum('amount');
        $remainingCancelRefund = round((float) $cancellation->refund_amount - $alreadyRefundedForCancel, 2);
        if ($amount > ($remainingCancelRefund + 0.01)) {
            throw new BusinessRuleException("المبلغ يتجاوز المتبقي من الاسترداد المستحق للإلغاء ({$remainingCancelRefund}).");
        }

        return $this->tx->run(function () use ($actor, $cancellation, $payment, $methodId, $amount, $reason) {
            $entry = $this->cancellations->createReversalEntry([
                'reversal_date' => Carbon::now(),
                'amount' => round($amount, 2),
                'reason' => trim($reason),
                'cancel_id' => $cancellation->cancel_id,
                'payment_id' => $payment->payment_id,
                'method_id' => $methodId,
                'approved_by_user_id' => $actor->userId,
            ]);

            $this->auditLog->log(
                $actor->userId,
                'REVERSAL_ENTRY_APPROVE',
                "اعتماد قيد معاكس بمبلغ {$entry->amount} على الإيصال {$payment->receipt_no} لإلغاء الحجز #{$cancellation->booking_id}"
            );

            return [
                'reversal_id' => (int) $entry->reversal_id,
                'amount' => (float) $entry->amount,
                'receipt_no' => $payment->receipt_no,
            ];
        });
    }

    private function calculateRefundByStage(\App\DAL\Models\Booking $booking, float $netPaid, string $stage): float
    {
        if ($netPaid <= 0) {
            return 0.0;
        }

        if ($stage === BookingStatus::PENDING->value) {
            return round($netPaid, 2);
        }

        // Confirmed stage: full refund if cancelled at least 1 day before earliest check-in,
        // otherwise deduct 1 nightly rate as late-cancellation fee.
        $earliestCheckIn = $booking->bookingRooms->min('check_in_date');
        if ($earliestCheckIn && Carbon::today()->lt(Carbon::parse($earliestCheckIn)->subDay())) {
            return round($netPaid, 2);
        }

        $firstNightPenalty = (float) ($booking->bookingRooms->sum('nightly_price') ?: 0.0);

        return max(0.0, round($netPaid - $firstNightPenalty, 2));
    }
}
