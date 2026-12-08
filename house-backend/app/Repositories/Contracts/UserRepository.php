<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepository
{
    /** @return Collection<int, User> */
    public function all(): Collection;

    public function findByEmail(string $email): ?User;

    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;

    public function fresh(User $user): User;

    public function lock(User $user): User;

    public function delete(User $user): void;

    public function issueToken(User $user, string $name): string;

    public function revokeTokens(User $user): void;
}
