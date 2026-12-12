<?php

namespace App\BLL\Services;

use App\BLL\DTOs\AuditLogDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\DAL\Contracts\AuditLogRepositoryInterface;
use App\DAL\Models\AuditLog;

class AuditLogService
{
    public function __construct(
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly PermissionService $permissions,
    ) {}

    public function log(int $userId, string $operationType, string $details): AuditLogDTO
    {
        $record = $this->auditLogs->record($operationType, $details, $userId);

        return $this->toDto($record->loadMissing('user'));
    }

    /** @return array<AuditLogDTO> */
    public function search(UserDTO $actor, ?string $operationType = null, ?int $userId = null, ?string $fromDate = null, ?string $toDate = null): array
    {
        $this->permissions->authorize($actor, Permission::AUDIT_VIEW);

        return $this->auditLogs
            ->search($operationType, $userId, $fromDate, $toDate)
            ->map(fn (AuditLog $log) => $this->toDto($log))
            ->all();
    }

    private function toDto(AuditLog $log): AuditLogDTO
    {
        return new AuditLogDTO(
            logId: (int) $log->log_id,
            operationType: $log->operation_type,
            opDatetime: $log->op_datetime->format('Y-m-d H:i:s'),
            details: $log->details,
            userId: (int) $log->user_id,
            userName: $log->user?->full_name ?? 'غير معروف',
        );
    }
}
