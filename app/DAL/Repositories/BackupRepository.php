<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\BackupRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupRepository implements BackupRepositoryInterface
{
    public function createDatabaseBackup(): array
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $connection = config('database.default');

        if ($connection === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            if ($dbPath && File::exists($dbPath)) {
                $filename = "hotel_backup_{$timestamp}.sqlite";
                $target = $dir . DIRECTORY_SEPARATOR . $filename;
                File::copy($dbPath, $target);

                return [
                    'filename' => $filename,
                    'path' => $target,
                    'size_bytes' => File::size($target),
                    'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ];
            }
        }

        // Portable JSON snapshot fallback for MySQL or in-memory SQLite
        $tables = [
            'roles', 'users', 'audit_logs', 'room_types', 'room_statuses', 'rooms',
            'seasons', 'room_season_prices', 'customers', 'bookings', 'companions',
            'booking_rooms', 'contracts', 'notifications', 'stay_extensions',
            'room_transfers', 'inspections', 'service_types', 'service_invoices',
            'invoices', 'payment_methods', 'payments', 'cancellations', 'reversal_entries',
        ];

        $snapshot = ['exported_at' => Carbon::now()->toIso8601String(), 'tables' => []];
        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $snapshot['tables'][$table] = DB::table($table)->get()->all();
            }
        }

        $filename = "hotel_backup_{$timestamp}.json";
        $target = $dir . DIRECTORY_SEPARATOR . $filename;
        File::put($target, json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return [
            'filename' => $filename,
            'path' => $target,
            'size_bytes' => File::size($target),
            'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
    }

    public function listBackups(): array
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->map(fn ($file) => [
                'filename' => $file->getFilename(),
                'path' => $file->getPathname(),
                'size_bytes' => $file->getSize(),
                'created_at' => date('Y-m-d H:i:s', $file->getMTime()),
            ])
            ->values()
            ->all();
    }
}
