<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\CustomerRepositoryInterface;
use App\DAL\Models\Customer;
use Illuminate\Support\Collection;

class CustomerRepository implements CustomerRepositoryInterface
{
    public function search(?string $query = null): Collection
    {
        return Customer::query()
            ->withCount('bookings')
            ->when($query !== null && trim($query) !== '', function ($q) use ($query) {
                $term = trim($query);
                $q->where(function ($sub) use ($term) {
                    $sub->where('full_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('id_number', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('customer_id')
            ->get();
    }

    public function findById(int $customerId): ?Customer
    {
        return Customer::query()->with('bookings.bookingRooms.room')->find($customerId);
    }

    public function create(array $data): Customer
    {
        return Customer::query()->create($data);
    }

    public function update(int $customerId, array $data): Customer
    {
        $customer = Customer::query()->findOrFail($customerId);
        $customer->update($data);

        return $customer;
    }
}
