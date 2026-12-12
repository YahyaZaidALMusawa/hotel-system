<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\AuthorizationException;

class PermissionService
{
    public function authorize(UserDTO $user, Permission|string $permission): void
    {
        $code = $permission instanceof Permission ? $permission->value : $permission;

        if (! $user->isActive) {
            throw new AuthorizationException('حساب المستخدم معطّل ولا يمكنه تنفيذ هذه العملية.');
        }

        if (! $user->hasPermission($code)) {
            throw new AuthorizationException('ليس لديك الصلاحية الكافية لتنفيذ هذا الإجراء.');
        }
    }
}
