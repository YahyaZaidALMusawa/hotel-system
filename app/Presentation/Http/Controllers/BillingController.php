<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Enums\PaymentType;
use App\BLL\Services\BookingService;
use App\BLL\Services\InvoiceService;
use App\BLL\Services\PaymentService;
use App\BLL\Services\ServiceBillingService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController
{
    use ResolvesActor;

    public function __construct(
        private readonly ServiceBillingService $services,
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
        private readonly BookingService $bookings,
    ) {}

    public function servicesIndex(Request $request): View
    {
        $actor = $this->actor($request);

        return view('billing.services', [
            'serviceTypes' => $this->services->listServiceTypes($actor),
            'serviceInvoices' => $this->services->listServiceInvoices($actor),
            'activeBookings' => $this->bookings->listBookings($actor, 'checked_in'),
        ]);
    }

    public function storeServiceType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:100'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->services->createServiceType($this->actor($request), $validated['service_name']);
        }, 'تمت إضافة نوع الخدمة بنجاح.');
    }

    public function storeServiceInvoice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'integer'],
            'service_type_id' => ['required', 'integer'],
            'external_inv_no' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'is_settled' => ['nullable', 'boolean'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->services->addServiceInvoice(
                $this->actor($request),
                (int) $validated['booking_id'],
                (int) $validated['service_type_id'],
                $validated['external_inv_no'],
                (float) $validated['amount'],
                (bool) ($validated['is_settled'] ?? false)
            );
        }, 'تم ربط فاتورة الخدمة بحساب النزيل بنجاح.');
    }

    public function settleServiceInvoice(Request $request, int $serviceInvId): RedirectResponse
    {
        return $this->handleAction(function () use ($request, $serviceInvId) {
            $this->services->settleServiceInvoice($this->actor($request), $serviceInvId);
        }, 'تمت تسوية فاتورة الخدمة بنجاح.');
    }

    public function invoicesIndex(Request $request): View
    {
        $actor = $this->actor($request);

        return view('billing.invoices', [
            'invoices' => $this->invoices->listInvoices($actor),
            'payments' => $this->payments->listPayments($actor),
        ]);
    }

    public function checkout(Request $request, int $bookingId): RedirectResponse
    {
        return $this->handleAction(function () use ($request, $bookingId) {
            $this->invoices->checkoutAndIssueInvoice($this->actor($request), $bookingId);
        }, 'تم إتمام المغادرة وإصدار الفاتورة النهائية وتحويل الغرفة للفحص والتنظيف.', 'bookings.show', ['bookingId' => $bookingId]);
    }

    public function recordPayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'integer'],
            'method_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_type' => ['required', 'string'],
        ]);

        $type = PaymentType::tryFrom($validated['payment_type']) ?? PaymentType::PARTIAL;

        return $this->handleAction(function () use ($request, $validated, $type) {
            $this->payments->recordPayment(
                $this->actor($request),
                (int) $validated['booking_id'],
                (int) $validated['method_id'],
                (float) $validated['amount'],
                $type
            );
        }, 'تم استلام الدفعة وإصدار سند القبض بنجاح.');
    }
}
