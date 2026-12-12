<?php

namespace App\BLL\Services;

use App\BLL\DTOs\RoleDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\RoleRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Contracts\UserRepositoryInterface;
use App\DAL\Models\Role;
use App\DAL\Models\User;

class UserManagementService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RoleRepositoryInterface $roles,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return array<UserDTO> */
    public function listUsers(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::USERS_MANAGE);

        return $this->users
            ->allWithRole()
            ->map(fn (User $u) => AuthService::mapUserToDto($u))
            ->all();
    }

    /** @return array<RoleDTO> */
    public function listRoles(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::USERS_MANAGE);

        return $this->roles
            ->all()
            ->map(fn (Role $r) => new RoleDTO((int) $r->role_id, $r->role_name, $r->permissions ?? []))
            ->all();
    }

    public function createUser(
        UserDTO $actor,
        string $fullName,
        string $username,
        string $password,
        ?string $phone,
        int $roleId,
        bool $isActive = true,
    ): UserDTO {
        $this->permissions->authorize($actor, Permission::USERS_MANAGE);

        $cleanUsername = trim($username);
        if ($cleanUsername === '' || strlen($password) < 6) {
            throw new BusinessRuleException('اسم المستخدم مطلوب وكلمة المرور يجب أن تكون 6 أحرف على الأقل.');
        }

        if ($this->users->usernameExists($cleanUsername)) {
            throw new BusinessRuleException("اسم المستخدم '{$cleanUsername}' مسجل مسبقاً.");
        }

        if (! $this->roles->findById($roleId)) {
            throw new EntityNotFoundException('الدور الوظيفي المحدد غير موجود.');
        }

        return $this->tx->run(function () use ($actor, $fullName, $cleanUsername, $password, $phone, $roleId, $isActive) {
            $user = $this->users->create([
                'full_name' => trim($fullName),
                'username' => $cleanUsername,
                'password' => $password,
                'phone' => $phone ? trim($phone) : null,
                'role_id' => $roleId,
                'is_active' => $isActive,
            ]);

            $this->auditLog->log($actor->userId, 'USER_CREATE', "إنشاء حساب المستخدم {$user->username} ({$user->full_name})");

            return AuthService::mapUserToDto($user);
        });
    }

    public function updateUser(
        UserDTO $actor,
        int $targetUserId,
        string $fullName,
        ?string $phone,
        int $roleId,
        bool $isActive,
        ?string $newPassword = null,
    ): UserDTO {
        $this->permissions->authorize($actor, Permission::USERS_MANAGE);

        $existing = $this->users->findById($targetUserId);
        if (! $existing) {
            throw new EntityNotFoundException('المستخدم غير موجود.');
        }

        if ($actor->userId === $targetUserId && ! $isActive) {
            throw new BusinessRuleException('لا يمكنك تعطيل حسابك الحالي أثناء تسجيل الدخول.');
        }

        if (! $this->roles->findById($roleId)) {
            throw new EntityNotFoundException('الدور الوظيفي المحدد غير موجود.');
        }

        return $this->tx->run(function () use ($actor, $targetUserId, $fullName, $phone, $roleId, $isActive, $newPassword) {
            $payload = [
                'full_name' => trim($fullName),
                'phone' => $phone ? trim($phone) : null,
                'role_id' => $roleId,
                'is_active' => $isActive,
            ];

            if ($newPassword !== null && $newPassword !== '') {
                if (strlen($newPassword) < 6) {
                    throw new BusinessRuleException('كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.');
                }
                $payload['password'] = $newPassword;
            }

            $updated = $this->users->update($targetUserId, $payload);
            $this->auditLog->log($actor->userId, 'USER_UPDATE', "تحديث بيانات المستخدم {$updated->username} (نشط: " . ($isActive ? 'نعم' : 'لا') . ')');

            return AuthService::mapUserToDto($updated);
        });
    }

    /** @param array<string> $permissions */
    public function updateRolePermissions(UserDTO $actor, int $roleId, array $permissions): RoleDTO
    {
        $this->permissions->authorize($actor, Permission::USERS_MANAGE);

        $role = $this->roles->findById($roleId);
        if (! $role) {
            throw new EntityNotFoundException('الدور الوظيفي غير موجود.');
        }

        $valid = Permission::allValues();
        $filtered = array_values(array_unique(array_filter(
            $permissions,
            fn (string $p) => $p === '*' || in_array($p, $valid, true)
        )));

        return $this->tx->run(function () use ($actor, $roleId, $filtered, $role) {
            $updated = $this->roles->updatePermissions($roleId, $filtered);
            $this->auditLog->log($actor->userId, 'ROLE_PERMISSIONS_UPDATE', "تحديث صلاحيات الدور {$role->role_name}");

            return new RoleDTO((int) $updated->role_id, $updated->role_name, $updated->permissions ?? []);
        });
    }
}
