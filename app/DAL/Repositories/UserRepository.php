<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\UserRepositoryInterface;
use App\DAL\Models\User;
use Illuminate\Support\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function allWithRole(): Collection
    {
        return User::query()
            ->with('role')
            ->orderBy('user_id')
            ->get();
    }

    public function findById(int $userId): ?User
    {
        return User::query()->with('role')->find($userId);
    }

    public function findByUsername(string $username): ?User
    {
        return User::query()->with('role')->where('username', $username)->first();
    }

    public function usernameExists(string $username, ?int $excludeUserId = null): bool
    {
        return User::query()
            ->where('username', $username)
            ->when($excludeUserId !== null, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
            ->exists();
    }

    public function create(array $data): User
    {
        $user = User::query()->create($data);

        return $user->load('role');
    }

    public function update(int $userId, array $data): User
    {
        $user = User::query()->findOrFail($userId);
        $user->fill($data);
        $user->save();

        return $user->load('role');
    }
}
