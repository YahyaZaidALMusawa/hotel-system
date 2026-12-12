<?php

namespace App\DAL\Contracts;

use App\DAL\Models\Role;
use Illuminate\Support\Collection;

interface RoleRepositoryInterface
{
    public function all(): Collection;

    public function findById(int $roleId): ?Role;

    public function findByName(string $roleName): ?Role;

    public function create(string $roleName, array $permissions): Role;

    public function updatePermissions(int $roleId, array $permissions): Role;
}
