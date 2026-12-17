<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

final class UserRepository
{
    public function admin(): ?User
    {
        return User::query()->orderBy('id')->first();
    }

    public function create(string $username, string $hash): void
    {
        User::query()->create(['username' => $username, 'password_hash' => $hash]);
    }

    public function setPassword(int $id, string $hash): void
    {
        User::query()->where('id', $id)->update(['password_hash' => $hash]);
    }
}
