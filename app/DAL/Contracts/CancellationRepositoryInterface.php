<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Cancellation;
use App\DAL\Models\ReversalEntry;
use Illuminate\Support\Collection;

interface CancellationRepositoryInterface
{
    public function listCancellations(): Collection;

    public function findById(int $cancelId): ?Cancellation;

    public function findByBookingId(int $bookingId): ?Cancellation;

    public function createCancellation(array $data): Cancellation;

    public function listReversalEntries(): Collection;

    public function createReversalEntry(array $data): ReversalEntry;
}
