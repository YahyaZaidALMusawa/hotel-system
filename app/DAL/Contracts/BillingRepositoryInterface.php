<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Invoice;
use App\DAL\Models\ServiceInvoice;
use App\DAL\Models\ServiceType;
use Illuminate\Support\Collection;

interface BillingRepositoryInterface
{
    public function listServiceTypes(): Collection;

    public function findServiceTypeById(int $serviceTypeId): ?ServiceType;

    public function createServiceType(string $serviceName): ServiceType;

    public function listServiceInvoices(?int $bookingId = null, ?bool $isSettled = null): Collection;

    public function findServiceInvoiceById(int $serviceInvId): ?ServiceInvoice;

    public function createServiceInvoice(array $data): ServiceInvoice;

    public function markServiceInvoiceSettled(int $serviceInvId): ServiceInvoice;

    public function countUnsettledServiceInvoices(int $bookingId): int;

    public function listInvoices(): Collection;

    public function findInvoiceById(int $invoiceId): ?Invoice;

    public function findInvoiceByBookingId(int $bookingId): ?Invoice;

    public function upsertFinalInvoice(int $bookingId, array $data): Invoice;
}
