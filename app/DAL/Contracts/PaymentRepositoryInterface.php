<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Payment;
use App\DAL\Models\PaymentMethod;
use Illuminate\Support\Collection;

interface PaymentRepositoryInterface
{
    public function listMethods(): Collection;

    public function findMethodById(int $methodId): ?PaymentMethod;

    public function listPayments(?int $bookingId = null): Collection;

    public function findById(int $paymentId): ?Payment;

    public function createPayment(array $data): Payment;

    public function nextPaymentSequence(): int;
}
