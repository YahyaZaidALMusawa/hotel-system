<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\BillingRepositoryInterface;
use App\DAL\Models\Invoice;
use App\DAL\Models\ServiceInvoice;
use App\DAL\Models\ServiceType;
use Illuminate\Support\Collection;

class BillingRepository implements BillingRepositoryInterface
{
    public function listServiceTypes(): Collection
    {
        return ServiceType::query()->orderBy('service_type_id')->get();
    }

    public function findServiceTypeById(int $serviceTypeId): ?ServiceType
    {
        return ServiceType::query()->find($serviceTypeId);
    }

    public function createServiceType(string $serviceName): ServiceType
    {
        return ServiceType::query()->create(['service_name' => $serviceName]);
    }

    public function listServiceInvoices(?int $bookingId = null, ?bool $isSettled = null): Collection
    {
        return ServiceInvoice::query()
            ->with(['booking.customer', 'serviceType'])
            ->when($bookingId !== null, fn ($q) => $q->where('booking_id', $bookingId))
            ->when($isSettled !== null, fn ($q) => $q->where('is_settled', $isSettled))
            ->orderByDesc('service_inv_id')
            ->get();
    }

    public function findServiceInvoiceById(int $serviceInvId): ?ServiceInvoice
    {
        return ServiceInvoice::query()->with(['booking', 'serviceType'])->find($serviceInvId);
    }

    public function createServiceInvoice(array $data): ServiceInvoice
    {
        return ServiceInvoice::query()->create($data)->load(['booking.customer', 'serviceType']);
    }

    public function markServiceInvoiceSettled(int $serviceInvId): ServiceInvoice
    {
        $inv = ServiceInvoice::query()->findOrFail($serviceInvId);
        $inv->is_settled = true;
        $inv->save();

        return $inv->load(['booking.customer', 'serviceType']);
    }

    public function countUnsettledServiceInvoices(int $bookingId): int
    {
        return ServiceInvoice::query()
            ->where('booking_id', $bookingId)
            ->where('is_settled', false)
            ->count();
    }

    public function listInvoices(): Collection
    {
        return Invoice::query()
            ->with(['booking.customer', 'booking.payments.reversalEntries', 'booking.bookingRooms.inspection'])
            ->orderByDesc('invoice_id')
            ->get();
    }

    public function findInvoiceById(int $invoiceId): ?Invoice
    {
        return Invoice::query()
            ->with([
                'booking.customer',
                'booking.bookingRooms.room.roomType',
                'booking.bookingRooms.inspection',
                'booking.serviceInvoices.serviceType',
                'booking.payments.method',
                'booking.payments.reversalEntries',
            ])
            ->find($invoiceId);
    }

    public function findInvoiceByBookingId(int $bookingId): ?Invoice
    {
        return Invoice::query()->where('booking_id', $bookingId)->first();
    }

    public function upsertFinalInvoice(int $bookingId, array $data): Invoice
    {
        return Invoice::query()->updateOrCreate(
            ['booking_id' => $bookingId],
            $data
        );
    }
}
