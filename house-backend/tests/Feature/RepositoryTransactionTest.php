<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Repositories\Contracts\FavoriteRepository;
use App\Repositories\Contracts\LookupRepository;
use App\Repositories\Contracts\PendingFileDeletionRepository;
use App\Repositories\Contracts\PropertyImageRepository;
use App\Repositories\Contracts\PropertyRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class RepositoryTransactionTest extends TestCase
{
    use DatabaseMigrations;

    public function test_repository_writes_share_the_callers_transaction_and_roll_back_together(): void
    {
        $category = PropertyCategory::factory()->create();
        $type = PropertyType::factory()->create();

        try {
            DB::transaction(function () use ($category, $type): void {
                $user = $this->app->make(UserRepository::class)->create([
                    'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'private-password', 'role' => 'owner',
                ]);
                $attributes = Property::factory()->make([
                    'user_id' => $user->id, 'category_id' => $category->id, 'type_id' => $type->id,
                ])->getAttributes();
                $property = $this->app->make(PropertyRepository::class)->create($user, $attributes);
                $this->app->make(PropertyImageRepository::class)->create($property, ['image_path' => '/storage/test.jpg']);
                $this->app->make(FavoriteRepository::class)->add($user, $property);
                $this->app->make(LookupRepository::class)->create(Feature::class, ['name' => 'Rollback option']);
                $this->app->make(PendingFileDeletionRepository::class)->ensureQueued('public', 'test.jpg');

                throw new RuntimeException('Abort the workflow');
            });
            $this->fail('The workflow should have failed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Abort the workflow', $exception->getMessage());
        }

        foreach (['users', 'properties', 'property_images', 'user_property_favorites', 'features', 'pending_file_deletions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_pending_deletion_deduplication_and_completion_are_scoped_to_the_disk(): void
    {
        $deletions = $this->app->make(PendingFileDeletionRepository::class);
        $deletions->ensureQueued('public', 'same.jpg');
        $deletions->ensureQueued('public', 'same.jpg');
        $deletions->ensureQueued('private', 'same.jpg');
        $this->assertDatabaseCount('pending_file_deletions', 2);

        $deletions->forget('public', 'same.jpg');

        $this->assertDatabaseCount('pending_file_deletions', 1);
        $this->assertDatabaseHas('pending_file_deletions', ['disk' => 'private', 'path' => 'same.jpg']);
    }
}
