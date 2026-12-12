<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\AuditLogRepositoryInterface;
use App\DAL\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AuditLogRepository implements AuditLogRepositoryInterface
{
    public function record(string $operationType, string $details, int $userId, ?string $opDatetime = null): AuditLog
    {
        return AuditLog::query()->create([
            'operation_type' => $operationType,
            'op_datetime' => $opDatetime ? Carbon::parse($opDatetime) : Carbon::now(),
            'details' => $details,
            'user_id' => $userId,
        ]);
    }

    public function search(?string $operationType = null, ?int $userId = null, ?string $fromDate = null, ?string $toDate = null, int $limit = 200): Collection
    {
        return AuditLog::query()
            ->with('user')
            ->when($operationType, fn ($q) => $q->where('operation_type', 'like', "%{$operationType}%"))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($fromDate, fn ($q) => $q->whereDate('op_datetime', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('op_datetime', '<=', $toDate))
            ->orderByDesc('op_datetime')
            ->orderByDesc('log_id')
            ->limit($limit)
            ->get();
    }
}
