<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\CancellationRepositoryInterface;
use App\DAL\Models\Cancellation;
use App\DAL\Models\ReversalEntry;
use Illuminate\Support\Collection;

class CancellationRepository implements CancellationRepositoryInterface
{
    public function listCancellations(): Collection
    {
        return Cancellation::query()
            ->with(['booking.customer', 'booking.payments.method', 'reversalEntries.method', 'reversalEntries.approvedBy'])
            ->orderByDesc('cancel_date')
            ->orderByDesc('cancel_id')
            ->get();
    }

    public function findById(int $cancelId): ?Cancellation
    {
        return Cancellation::query()
            ->with(['booking.customer', 'booking.payments.reversalEntries', 'reversalEntries.method', 'reversalEntries.approvedBy'])
            ->find($cancelId);
    }

    public function findByBookingId(int $bookingId): ?Cancellation
    {
        return Cancellation::query()->where('booking_id', $bookingId)->first();
    }

    public function createCancellation(array $data): Cancellation
    {
        return Cancellation::query()->create($data)->load(['booking.customer']);
    }

    public function listReversalEntries(): Collection
    {
        return ReversalEntry::query()
            ->with(['cancellation.booking.customer', 'payment', 'method', 'approvedBy'])
            ->orderByDesc('reversal_date')
            ->orderByDesc('reversal_id')
            ->get();
    }

    public function createReversalEntry(array $data): ReversalEntry
    {
        return ReversalEntry::query()->create($data)->load(['cancellation.booking.customer', 'payment', 'method', 'approvedBy']);
    }
}
