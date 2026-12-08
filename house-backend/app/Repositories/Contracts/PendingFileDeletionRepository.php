<?php

namespace App\Repositories\Contracts;

use App\Models\PendingFileDeletion;
use Illuminate\Database\Eloquent\Collection;

interface PendingFileDeletionRepository
{
    public function ensureQueued(string $disk, string $path): void;

    /** @return Collection<int, PendingFileDeletion> */
    public function pending(int $limit): Collection;

    public function forget(string $disk, string $path): void;

    public function recordFailure(string $disk, string $path, string $message): void;
}
