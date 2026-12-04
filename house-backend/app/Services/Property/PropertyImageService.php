<?php

namespace App\Services\Property;

use App\Models\PendingFileDeletion;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PropertyImageService
{
    public const MAX_IMAGES = 5;

    public function ensureCapacity(Property $property, int $incoming, int $deleting = 0): void
    {
        $current = $property->images()->lockForUpdate()->get(['id'])->count();
        $total = max(0, $current - $deleting) + $incoming;

        if ($total > self::MAX_IMAGES) {
            throw ValidationException::withMessages([
                'images' => [sprintf('每個物件最多只能有 %d 張圖片。', self::MAX_IMAGES)],
            ]);
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     *                                           The caller owns transaction rollback and physical-file compensation. Paths
     *                                           are written to the reference immediately so they are still available when
     *                                           a later database insert throws.
     * @param  array<int, string>  $storedPaths
     * @return Collection<int, PropertyImage>
     */
    public function storeMany(Property $property, array $files, array &$storedPaths): Collection
    {
        $created = collect();

        foreach ($files as $file) {
            $path = Storage::disk('public')->putFile("properties/{$property->getKey()}", $file);

            if ($path === false) {
                throw new RuntimeException('Property image could not be stored.');
            }

            $storedPaths[] = $path;
            $created->push($property->images()->create([
                'image_path' => Storage::disk('public')->url($path),
            ]));
        }

        return $created;
    }

    /**
     * Delete paths stored in the database after the matching transaction has
     * committed. Failures are logged without turning a committed request into
     * a misleading 500 response.
     *
     * @param  iterable<int, string>  $storedValues
     */
    public function deleteStoredValues(iterable $storedValues): void
    {
        $this->deleteRelativePaths($this->queueStoredValuesForDeletion($storedValues));
    }

    /**
     * Persist cleanup intent in the current database transaction. Callers can
     * commit safely: a crashed process leaves a durable record for the hourly
     * retry command instead of silently orphaning a file.
     *
     * @param  iterable<int, string>  $storedValues
     * @return array<int, string>
     */
    public function queueStoredValuesForDeletion(iterable $storedValues): array
    {
        $paths = [];

        foreach ($storedValues as $storedValue) {
            $path = $this->relativePath($storedValue);

            if ($path === '') {
                continue;
            }

            $paths[] = $path;
            $this->ensurePendingDeletion($path);
        }

        return array_values(array_unique($paths));
    }

    /** @param array<int, string> $paths */
    public function deleteRelativePaths(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            $this->deleteRelativePath($path);
        }
    }

    /**
     * @return array{processed: int, deleted: int, failed: int}
     */
    public function retryPendingDeletions(int $limit = 100): array
    {
        $pending = PendingFileDeletion::query()
            ->oldest()
            ->limit(max(1, min($limit, 1000)))
            ->get();
        $deleted = 0;

        foreach ($pending as $deletion) {
            if ($this->deleteRelativePath($deletion->path)) {
                $deleted++;
            }
        }

        return [
            'processed' => $pending->count(),
            'deleted' => $deleted,
            'failed' => $pending->count() - $deleted,
        ];
    }

    private function deleteRelativePath(string $path): bool
    {
        try {
            $disk = Storage::disk('public');
            $deleted = $disk->delete($path);

            if (! $deleted && $disk->exists($path)) {
                throw new RuntimeException('Storage driver did not delete the file.');
            }

            PendingFileDeletion::query()
                ->where('disk', 'public')
                ->where('path_hash', $this->pathHash($path))
                ->delete();

            return true;
        } catch (Throwable $exception) {
            $this->recordFailedDeletion($path, $exception);

            Log::warning('Property image cleanup failed and was queued for retry.', [
                'path' => $path,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function ensurePendingDeletion(string $path): void
    {
        PendingFileDeletion::query()->firstOrCreate(
            ['disk' => 'public', 'path_hash' => $this->pathHash($path)],
            ['path' => $path],
        );
    }

    private function recordFailedDeletion(string $path, Throwable $exception): void
    {
        try {
            $deletion = PendingFileDeletion::query()->firstOrNew([
                'disk' => 'public',
                'path_hash' => $this->pathHash($path),
            ]);
            $deletion->path = $path;
            $deletion->attempts = ((int) $deletion->attempts) + 1;
            $deletion->last_error = mb_substr($exception->getMessage(), 0, 2000);
            $deletion->last_attempt_at = now();
            $deletion->save();
        } catch (Throwable $queueException) {
            Log::error('Could not persist a failed property image cleanup.', [
                'path' => $path,
                'exception' => $queueException->getMessage(),
            ]);
        }
    }

    private function pathHash(string $path): string
    {
        return hash('sha256', $path);
    }

    private function relativePath(string $storedValue): string
    {
        $path = parse_url($storedValue, PHP_URL_PATH) ?: $storedValue;
        $normalized = str_replace('\\', '/', $path);
        $marker = '/storage/';

        if (str_contains($normalized, $marker)) {
            return ltrim(substr($normalized, strpos($normalized, $marker) + strlen($marker)), '/');
        }

        return ltrim($normalized, '/');
    }
}
