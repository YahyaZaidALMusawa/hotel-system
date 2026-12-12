<?php

namespace App\BLL\DTOs;

readonly class AuditLogDTO
{
    public function __construct(
        public int $logId,
        public string $operationType,
        public string $opDatetime,
        public string $details,
        public int $userId,
        public string $userName,
    ) {}
}
