<?php

namespace App\DAL\Contracts;

use App\DAL\Models\AuditLog;
use Illuminate\Support\Collection;

interface AuditLogRepositoryInterface
{
    public function record(string $operationType, string $details, int $userId, ?string $opDatetime = null): AuditLog;

    public function search(?string $operationType = null, ?int $userId = null, ?string $fromDate = null, ?string $toDate = null, int $limit = 200): Collection;
}
