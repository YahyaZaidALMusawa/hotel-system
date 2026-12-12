<?php

namespace App\BLL\DTOs;

readonly class RoleDTO
{
    /** @param array<string> $permissions */
    public function __construct(
        public int $roleId,
        public string $roleName,
        public array $permissions,
    ) {}
}
