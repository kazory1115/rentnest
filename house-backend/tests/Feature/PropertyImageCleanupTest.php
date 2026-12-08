<?php

namespace Tests\Feature;

use App\Services\Property\PropertyImageService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PropertyImageCleanupTest extends TestCase
{
    use DatabaseMigrations;

    public function test_failed_deletion_retains_one_retry_record_and_updates_attempts(): void
    {
        Storage::shouldReceive('disk')
            ->with('public')
            ->twice()
            ->andThrow(new RuntimeException('Storage unavailable'));
        $images = $this->app->make(PropertyImageService::class);
        $path = 'properties/retry-image.jpg';

        $images->deleteStoredValues(['/storage/' . $path]);

        $this->assertDatabaseHas('pending_file_deletions', [
            'disk' => 'public',
            'path' => $path,
            'path_hash' => hash('sha256', $path),
            'attempts' => 1,
            'last_error' => 'Storage unavailable',
        ]);

        $images->retryPendingDeletions();

        $this->assertDatabaseCount('pending_file_deletions', 1);
        $this->assertDatabaseHas('pending_file_deletions', [
            'path' => $path,
            'attempts' => 2,
        ]);
    }
}
