<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Exceptions\AuthorizationException;
use App\BLL\Exceptions\BusinessRuleException;
use App\DAL\Contracts\UserRepositoryInterface;
use App\DAL\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AuditLogService $auditLog,
    ) {}

    public function attemptLogin(string $username, string $password): UserDTO
    {
        $user = $this->users->findByUsername(trim($username));

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new BusinessRuleException('اسم المستخدم أو كلمة المرور غير صحيحة.');
        }

        if (! $user->is_active) {
            throw new AuthorizationException('هذا الحساب موقوف حالياً. يرجى مراجعة مدير النظام.');
        }

        $this->auditLog->log((int) $user->user_id, 'LOGIN', "تسجيل دخول المستخدم {$user->username}");

        return self::mapUserToDto($user);
    }

    public function getActiveUserById(int $userId): ?UserDTO
    {
        $user = $this->users->findById($userId);

        if (! $user || ! $user->is_active) {
            return null;
        }

        return self::mapUserToDto($user);
    }

    public function recordLogout(UserDTO $user): void
    {
        $this->auditLog->log($user->userId, 'LOGOUT', "تسجيل خروج المستخدم {$user->username}");
    }

    public static function mapUserToDto(User $user): UserDTO
    {
        return new UserDTO(
            userId: (int) $user->user_id,
            fullName: $user->full_name,
            username: $user->username,
            phone: $user->phone,
            isActive: (bool) $user->is_active,
            roleId: (int) $user->role_id,
            roleName: $user->role?->role_name ?? 'غير محدد',
            permissions: $user->role?->permissions ?? [],
        );
    }
}
