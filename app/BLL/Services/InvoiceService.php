<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\NotificationChannel;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BillingRepositoryInterface;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Models\Invoice;
use Carbon\Carbon;

class InvoiceService
{
    public function __construct(
        private readonly BillingRepositoryInterface $billing,
        private readonly BookingRepositoryInterface $bookings,
        private readonly BookingService $bookingService,
        private readonly RoomManagementService $roomManagement,
        private readonly NotificationService $notifications,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listInvoices(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::INVOICES_VIEW);

        return $this->billing->listInvoices()->map(fn (Invoice $inv) => $this->mapInvoice($inv))->all();
    }

    public function getInvoice(UserDTO $actor, int $invoiceId): array
    {
        $this->permissions->authorize($actor, Permission::INVOICES_VIEW);

        $inv = $this->billing->findInvoiceById($invoiceId);
        if (! $inv) {
            throw new EntityNotFoundException('الفاتورة غير موجودة.');
        }

        return $this->mapInvoice($inv);
    }

    /**
     * Execute Guest Check-Out:
     * 1. Blocks checkout if any external service invoice is unsettled.
     * 2. Blocks checkout if balance_due > 0 (unless already settled via payments).
     * 3. Issues/updates final INVOICE, marks booking checked_out, transitions rooms to CLEANING (pending inspection),
     *    sends notification, and logs operation.
     */
    public function checkoutAndIssueInvoice(UserDTO $actor, int $bookingId): array
    {
        $this->permissions->authorize($actor, Permission::CHECKOUT_EXECUTE);

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        if ($booking->booking_status !== BookingStatus::CHECKED_IN->value) {
            throw new BusinessRuleException('لا يمكن إتمام المغادرة إلا لحجز في حالة الإقامة (تم تسجيل الوصول).');
        }

        $unsettledCount = $this->billing->countUnsettledServiceInvoices($bookingId);
        if ($unsettledCount > 0) {
            throw new BusinessRuleException("لا يمكن إتمام المغادرة: توجد ({$unsettledCount}) فاتورة خدمات خارجية غير مسددة على حساب النزيل. يرجى تسويتها أولاً.");
        }

        $summary = $this->bookingService->mapToDto($booking);
        if ($summary->balanceDue > 0.01) {
            throw new BusinessRuleException("لا يمكن إتمام المغادرة قبل سداد الرصيد المتبقي البالغ ({$summary->balanceDue}).");
        }

        return $this->tx->run(function () use ($actor, $booking, $summary) {
            $invoiceNo = sprintf('INV-%s-%05d', Carbon::now()->format('Y'), $booking->booking_id);
            $servicesAndDamage = round($summary->servicesTotal + $summary->damageTotal, 2);

            $invoice = $this->billing->upsertFinalInvoice((int) $booking->booking_id, [
                'invoice_no' => $invoiceNo,
                'issue_date' => Carbon::today()->toDateString(),
                'room_charges' => $summary->roomChargesTotal,
                'services_total' => $servicesAndDamage,
                'discount' => $summary->discountAmount,
                'total_amount' => $summary->grossTotal,
            ]);

            $this->bookings->updateBooking((int) $booking->booking_id, [
                'booking_status' => BookingStatus::CHECKED_OUT->value,
            ]);

            foreach ($booking->bookingRooms as $br) {
                $this->roomManagement->transitionRoomStatus(
                    (int) $br->room_id,
                    RoomStatusCode::CLEANING,
                    $actor->userId,
                    "مغادرة الحجز #{$booking->booking_id} — بانتظار الفحص والتجهيز"
                );
            }

            $this->notifications->sendForBooking(
                (int) $booking->booking_id,
                "شكراً لإقامتكم معنا {$booking->customer->full_name}. تم تسجيل المغادرة وإصدار الفاتورة النهائية رقم {$invoiceNo}.",
                NotificationChannel::WHATSAPP,
                $actor->userId
            );

            $this->auditLog->log(
                $actor->userId,
                'CHECK_OUT',
                "تسجيل مغادرة الحجز #{$booking->booking_id} وإصدار الفاتورة النهائية {$invoiceNo} بإجمالي {$summary->grossTotal}"
            );

            return $this->mapInvoice($this->billing->findInvoiceById((int) $invoice->invoice_id));
        });
    }

    private function mapInvoice(Invoice $inv): array
    {
        $booking = $inv->booking;
        $completedPaid = (float) ($booking?->payments->where('status', 'completed')->sum('amount') ?? 0);
        $reversed = (float) ($booking?->payments->sum(fn ($p) => $p->reversalEntries->sum('amount')) ?? 0);
        $netPaid = max(0.0, round($completedPaid - $reversed, 2));
        $balanceDue = max(0.0, round((float) $inv->total_amount - $netPaid, 2));

        return [
            'invoice_id' => (int) $inv->invoice_id,
            'invoice_no' => $inv->invoice_no,
            'issue_date' => $inv->issue_date->format('Y-m-d'),
            'room_charges' => (float) $inv->room_charges,
            'services_total' => (float) $inv->services_total,
            'discount' => (float) $inv->discount,
            'total_amount' => (float) $inv->total_amount,
            'net_paid' => $netPaid,
            'balance_due' => $balanceDue,
            'booking_id' => (int) $inv->booking_id,
            'customer_name' => $booking?->customer?->full_name ?? '',
            'customer_phone' => $booking?->customer?->phone ?? '',
        ];
    }
}
