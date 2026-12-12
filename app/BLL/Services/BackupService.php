<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\DAL\Contracts\BackupRepositoryInterface;

class BackupService
{
    public function __construct(
        private readonly BackupRepositoryInterface $backups,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    public function listBackups(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BACKUP_MANAGE);

        return $this->backups->listBackups();
    }

    public function createBackup(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::BACKUP_MANAGE);

        $backup = $this->backups->createDatabaseBackup();
        $this->auditLog->log($actor->userId, 'DATABASE_BACKUP', "إنشاء نسخة احتياطية: {$backup['filename']}");

        return $backup;
    }
}
