<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\PaymentRepositoryInterface;
use App\DAL\Models\Payment;
use App\DAL\Models\PaymentMethod;
use Illuminate\Support\Collection;

class PaymentRepository implements PaymentRepositoryInterface
{
    public function listMethods(): Collection
    {
        return PaymentMethod::query()->orderBy('method_id')->get();
    }

    public function findMethodById(int $methodId): ?PaymentMethod
    {
        return PaymentMethod::query()->find($methodId);
    }

    public function listPayments(?int $bookingId = null): Collection
    {
        return Payment::query()
            ->with(['booking.customer', 'method', 'receivedBy', 'reversalEntries'])
            ->when($bookingId !== null, fn ($q) => $q->where('booking_id', $bookingId))
            ->orderByDesc('payment_date')
            ->orderByDesc('payment_id')
            ->get();
    }

    public function findById(int $paymentId): ?Payment
    {
        return Payment::query()
            ->with(['booking.customer', 'method', 'receivedBy', 'reversalEntries'])
            ->find($paymentId);
    }

    public function createPayment(array $data): Payment
    {
        return Payment::query()->create($data)->load(['booking.customer', 'method', 'receivedBy']);
    }

    public function nextPaymentSequence(): int
    {
        return ((int) Payment::query()->max('payment_id')) + 1;
    }
}
