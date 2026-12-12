<?php

namespace App\DAL\Contracts;

interface BackupRepositoryInterface
{
    public function createDatabaseBackup(): array;

    public function listBackups(): array;
}
