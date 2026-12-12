<?php

namespace App\DAL\Contracts;

use App\DAL\Models\User;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    public function allWithRole(): Collection;

    public function findById(int $userId): ?User;

    public function findByUsername(string $username): ?User;

    public function usernameExists(string $username, ?int $excludeUserId = null): bool;

    public function create(array $data): User;

    public function update(int $userId, array $data): User;
}
