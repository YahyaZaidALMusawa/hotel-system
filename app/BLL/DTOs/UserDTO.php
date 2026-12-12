<?php

namespace App\BLL\DTOs;

readonly class UserDTO
{
    /** @param array<string> $permissions */
    public function __construct(
        public int $userId,
        public string $fullName,
        public string $username,
        public ?string $phone,
        public bool $isActive,
        public int $roleId,
        public string $roleName,
        public array $permissions,
    ) {}

    public function hasPermission(string $permission): bool
    {
        return in_array('*', $this->permissions, true)
            || in_array($permission, $this->permissions, true);
    }
}
