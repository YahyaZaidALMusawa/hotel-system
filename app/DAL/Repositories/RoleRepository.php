<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\RoleRepositoryInterface;
use App\DAL\Models\Role;
use Illuminate\Support\Collection;

class RoleRepository implements RoleRepositoryInterface
{
    public function all(): Collection
    {
        return Role::query()->orderBy('role_id')->get();
    }

    public function findById(int $roleId): ?Role
    {
        return Role::query()->find($roleId);
    }

    public function findByName(string $roleName): ?Role
    {
        return Role::query()->where('role_name', $roleName)->first();
    }

    public function create(string $roleName, array $permissions): Role
    {
        return Role::query()->create([
            'role_name' => $roleName,
            'permissions' => $permissions,
        ]);
    }

    public function updatePermissions(int $roleId, array $permissions): Role
    {
        $role = Role::query()->findOrFail($roleId);
        $role->permissions = $permissions;
        $role->save();

        return $role;
    }
}
