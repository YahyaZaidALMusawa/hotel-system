<?php

namespace App\BLL\Services;

use App\BLL\DTOs\CustomerDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\CustomerRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Models\Customer;

class CustomerService
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return array<CustomerDTO> */
    public function search(UserDTO $actor, ?string $query = null): array
    {
        $this->permissions->authorize($actor, Permission::CUSTOMERS_VIEW);

        return $this->customers
            ->search($query)
            ->map(fn (Customer $c) => $this->toDto($c))
            ->all();
    }

    public function getById(UserDTO $actor, int $customerId): CustomerDTO
    {
        $this->permissions->authorize($actor, Permission::CUSTOMERS_VIEW);

        $customer = $this->customers->findById($customerId);
        if (! $customer) {
            throw new EntityNotFoundException('بيانات النزيل غير موجودة.');
        }

        return $this->toDto($customer);
    }

    public function create(
        UserDTO $actor,
        string $fullName,
        string $phone,
        string $nationality,
        string $idNumber,
        string $idType,
    ): CustomerDTO {
        $this->permissions->authorize($actor, Permission::CUSTOMERS_MANAGE);

        if (trim($fullName) === '' || trim($phone) === '' || trim($idNumber) === '') {
            throw new BusinessRuleException('الاسم الكامل ورقم الهاتف ورقم الهوية حقول مطلوبة.');
        }

        return $this->tx->run(function () use ($actor, $fullName, $phone, $nationality, $idNumber, $idType) {
            $customer = $this->customers->create([
                'full_name' => trim($fullName),
                'phone' => trim($phone),
                'nationality' => trim($nationality),
                'id_number' => trim($idNumber),
                'id_type' => trim($idType),
            ]);

            $this->auditLog->log($actor->userId, 'CUSTOMER_CREATE', "إضافة نزيل جديد: {$customer->full_name} ({$customer->id_number})");

            return $this->toDto($customer);
        });
    }

    public function update(
        UserDTO $actor,
        int $customerId,
        string $fullName,
        string $phone,
        string $nationality,
        string $idNumber,
        string $idType,
    ): CustomerDTO {
        $this->permissions->authorize($actor, Permission::CUSTOMERS_MANAGE);

        if (! $this->customers->findById($customerId)) {
            throw new EntityNotFoundException('بيانات النزيل غير موجودة.');
        }

        return $this->tx->run(function () use ($actor, $customerId, $fullName, $phone, $nationality, $idNumber, $idType) {
            $customer = $this->customers->update($customerId, [
                'full_name' => trim($fullName),
                'phone' => trim($phone),
                'nationality' => trim($nationality),
                'id_number' => trim($idNumber),
                'id_type' => trim($idType),
            ]);

            $this->auditLog->log($actor->userId, 'CUSTOMER_UPDATE', "تحديث بيانات النزيل #{$customerId}: {$customer->full_name}");

            return $this->toDto($customer);
        });
    }

    private function toDto(Customer $customer): CustomerDTO
    {
        return new CustomerDTO(
            customerId: (int) $customer->customer_id,
            fullName: $customer->full_name,
            phone: $customer->phone,
            nationality: $customer->nationality,
            idNumber: $customer->id_number,
            idType: $customer->id_type,
            bookingsCount: (int) ($customer->bookings_count ?? $customer->bookings?->count() ?? 0),
        );
    }
}
