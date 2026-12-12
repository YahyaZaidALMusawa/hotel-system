<?php

namespace Database\Seeders;

use App\BLL\Enums\Permission;
use App\DAL\Models\Role;
use App\DAL\Models\User;
use Illuminate\Database\Seeder;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->updateOrCreate(
            ['role_name' => 'مدير النظام'],
            ['permissions' => ['*']]
        );

        $receptionRole = Role::query()->updateOrCreate(
            ['role_name' => 'موظف استقبال إدخال'],
            ['permissions' => [
                Permission::DASHBOARD_VIEW->value,
                Permission::ROOMS_VIEW->value,
                Permission::CUSTOMERS_VIEW->value,
                Permission::CUSTOMERS_MANAGE->value,
                Permission::BOOKINGS_VIEW->value,
                Permission::BOOKINGS_CREATE->value,
                Permission::BOOKINGS_EDIT->value,
                Permission::BOOKINGS_CANCEL->value,
                Permission::CHECKIN_EXECUTE->value,
                Permission::CHECKOUT_EXECUTE->value,
                Permission::STAYS_EXTEND->value,
                Permission::ROOMS_TRANSFER->value,
                Permission::INSPECTIONS_MANAGE->value,
                Permission::SERVICES_MANAGE->value,
                Permission::INVOICES_VIEW->value,
                Permission::PAYMENTS_RECEIVE->value,
                Permission::REVERSALS_APPROVE->value,
                Permission::REPORTS_VIEW->value,
            ]]
        );

        $viewerRole = Role::query()->updateOrCreate(
            ['role_name' => 'موظف عرض'],
            ['permissions' => [
                Permission::DASHBOARD_VIEW->value,
                Permission::ROOMS_VIEW->value,
                Permission::CUSTOMERS_VIEW->value,
                Permission::BOOKINGS_VIEW->value,
                Permission::INVOICES_VIEW->value,
                Permission::REPORTS_VIEW->value,
            ]]
        );

        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'full_name' => 'عمر أمين (مدير النظام)',
                'password' => 'password123',
                'phone' => '0500000001',
                'is_active' => true,
                'role_id' => $adminRole->role_id,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'reception'],
            [
                'full_name' => 'سارة القحطاني (استقبال)',
                'password' => 'password123',
                'phone' => '0500000002',
                'is_active' => true,
                'role_id' => $receptionRole->role_id,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'viewer'],
            [
                'full_name' => 'فهد الحربي (مراقب عرض)',
                'password' => 'password123',
                'phone' => '0500000003',
                'is_active' => true,
                'role_id' => $viewerRole->role_id,
            ]
        );
    }
}
