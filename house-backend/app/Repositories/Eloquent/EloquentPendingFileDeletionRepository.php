<?php

namespace App\Repositories\Eloquent;

use App\Models\PendingFileDeletion;
use App\Repositories\Contracts\PendingFileDeletionRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPendingFileDeletionRepository implements PendingFileDeletionRepository
{
    public function ensureQueued(string $disk, string $path): void
    {
        PendingFileDeletion::query()->firstOrCreate(
            ['disk' => $disk, 'path_hash' => $this->pathHash($path)],
            ['path' => $path],
        );
    }

    public function pending(int $limit): Collection
    {
        return PendingFileDeletion::query()->oldest()->limit($limit)->get();
    }

    public function forget(string $disk, string $path): void
    {
        PendingFileDeletion::query()
            ->where('disk', $disk)
            ->where('path_hash', $this->pathHash($path))
            ->delete();
    }

    public function recordFailure(string $disk, string $path, string $message): void
    {
        $deletion = PendingFileDeletion::query()->firstOrNew([
            'disk' => $disk,
            'path_hash' => $this->pathHash($path),
        ]);
        $deletion->path = $path;
        $deletion->attempts = ((int) $deletion->attempts) + 1;
        $deletion->last_error = $message;
        $deletion->last_attempt_at = now();
        $deletion->save();
    }

    private function pathHash(string $path): string
    {
        return hash('sha256', $path);
    }
}
