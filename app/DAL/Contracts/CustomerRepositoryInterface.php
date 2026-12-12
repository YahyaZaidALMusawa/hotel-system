<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Customer;
use Illuminate\Support\Collection;

interface CustomerRepositoryInterface
{
    public function search(?string $query = null): Collection;

    public function findById(int $customerId): ?Customer;

    public function create(array $data): Customer;

    public function update(int $customerId, array $data): Customer;
}
