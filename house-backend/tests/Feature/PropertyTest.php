<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\PendingFileDeletion;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\Property\PropertyService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class PropertyTest extends TestCase
{
    use DatabaseMigrations;

    private User $owner;

    private PropertyCategory $category;

    private PropertyType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->category = PropertyCategory::factory()->create([
            'name' => '租賃',
            'slug' => 'rent',
        ]);
        $this->type = PropertyType::factory()->create(['name' => '套房']);
    }

    public function test_public_list_supports_legacy_filters_and_hides_private_user_fields(): void
    {
        $this->owner->update([
            'phone_number' => '0912345678',
            'line_id' => 'landlord-line',
        ]);

        Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
            'city' => 'Taipei',
            'price' => 15000,
        ]);
        Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
            'city' => 'Kaohsiung',
            'price' => 25000,
        ]);

        $response = $this->getJson('/api/properties?city=Taipei&min_price=10000&max_price=20000');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.city', 'Taipei')
            ->assertJsonPath('data.0.user.phone_number', '0912345678')
            ->assertJsonMissingPath('data.0.user.email')
            ->assertJsonMissingPath('data.0.user.role');
    }

    public function test_list_rejects_unbounded_page_sizes_and_invalid_ranges(): void
    {
        $this->getJson('/api/properties?limit=1000')->assertUnprocessable();
        $this->getJson('/api/properties?price_range[]=20000&price_range[]=10000')->assertUnprocessable();
        $this->getJson('/api/properties?area_range=30-10')->assertUnprocessable();
    }

    public function test_owner_can_create_property_with_relations_and_images(): void
    {
        Storage::fake('public');
        $feature = Feature::factory()->create();

        $payload = $this->validPayload([
            'feature_ids' => [$feature->id],
            'images' => [UploadedFile::fake()->create('property.png', 10, 'image/png')],
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post('/api/properties', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'Property created successfully')
            ->assertJsonCount(1, 'property.features')
            ->assertJsonCount(1, 'property.images');

        $this->assertDatabaseHas('properties', ['title' => '可靠的測試物件']);
        $this->assertDatabaseHas('property_feature', ['feature_id' => $feature->id]);

        $relativePath = str_replace('/storage/', '', $response->json('property.images.0.image_path'));
        Storage::disk('public')->assertExists($relativePath);
    }

    public function test_seeker_cannot_create_property(): void
    {
        $seeker = User::factory()->create(['role' => 'seeker']);

        $this->actingAs($seeker, 'sanctum')
            ->postJson('/api/properties', $this->validPayload())
            ->assertForbidden();
    }

    public function test_update_is_authorized_and_clears_missing_full_form_relationships(): void
    {
        $feature = Feature::factory()->create();
        $property = Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
            'description' => '應被清除',
            'lease_type' => 'short',
            'move_in_date' => now()->addMonth(),
            'business_type' => '應被清除',
        ]);
        $property->features()->attach($feature);

        $payload = $this->validPayload(['title' => '更新後的標題']);
        unset($payload['description'], $payload['lease_type']);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/properties/{$property->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('message', 'Property updated successfully')
            ->assertJsonPath('property.title', '更新後的標題')
            ->assertJsonPath('property.description', null)
            ->assertJsonPath('property.lease_type', null)
            ->assertJsonPath('property.move_in_date', null)
            ->assertJsonPath('property.business_type', null)
            ->assertJsonCount(0, 'property.features');

        $otherOwner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($otherOwner, 'sanctum')
            ->putJson("/api/properties/{$property->id}", $this->validPayload())
            ->assertForbidden();
    }

    public function test_image_upload_checks_ownership_and_total_capacity(): void
    {
        Storage::fake('public');
        $property = Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
        ]);

        $otherOwner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($otherOwner, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/properties/{$property->id}/images", [
                'images' => [UploadedFile::fake()->create('unauthorized.png', 10, 'image/png')],
            ])
            ->assertForbidden();

        foreach (range(1, 4) as $index) {
            $property->images()->create(['image_path' => "/storage/properties/{$property->id}/{$index}.jpg"]);
        }

        $this->actingAs($this->owner, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/properties/{$property->id}/images", [
                'images' => [
                    UploadedFile::fake()->create('one.png', 10, 'image/png'),
                    UploadedFile::fake()->create('two.png', 10, 'image/png'),
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->assertDatabaseCount('property_images', 4);
    }

    public function test_standalone_upload_accepts_heic_and_enforces_five_megabyte_limit(): void
    {
        Storage::fake('public');
        $property = Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/properties/{$property->id}/images", [
                'images' => [UploadedFile::fake()->create('phone.heic', 100, 'image/heic')],
            ])
            ->assertCreated()
            ->assertJsonCount(1, 'images');

        $this->actingAs($this->owner, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/properties/{$property->id}/images", [
                'images' => [UploadedFile::fake()->create('too-large.jpg', 5121, 'image/jpeg')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');
    }

    public function test_delete_removes_database_record_and_physical_images(): void
    {
        Storage::fake('public');
        $property = Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
        ]);
        $path = "properties/{$property->id}/delete-me.jpg";
        Storage::disk('public')->put($path, 'image');
        $property->images()->create(['image_path' => Storage::disk('public')->url($path)]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/properties/{$property->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Property deleted successfully');

        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('pending_file_deletions', 0);
    }

    public function test_service_enforces_role_and_owns_its_transaction_boundary(): void
    {
        $service = $this->app->make(PropertyService::class);
        $seeker = User::factory()->seeker()->create();

        try {
            $service->create($seeker, $this->validPayload());
            $this->fail('A seeker must not be able to create a property through the service.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('properties', 0);
        }

        DB::beginTransaction();

        try {
            $service->create($this->owner, $this->validPayload());
            $this->fail('PropertyService must reject an outer database transaction.');
        } catch (LogicException) {
            $this->assertDatabaseCount('properties', 0);
        } finally {
            DB::rollBack();
        }
    }

    public function test_failed_image_metadata_insert_compensates_the_stored_file(): void
    {
        Storage::fake('public');
        $service = $this->app->make(PropertyService::class);

        PropertyImage::creating(static function (): never {
            throw new RuntimeException('Simulated image metadata failure.');
        });

        try {
            $service->create($this->owner, $this->validPayload([
                'images' => [UploadedFile::fake()->create('rollback.png', 10, 'image/png')],
            ]));
            $this->fail('The simulated image metadata failure must bubble up.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated image metadata failure.', $exception->getMessage());
        } finally {
            Event::forget('eloquent.creating: '.PropertyImage::class);
        }

        $this->assertDatabaseCount('properties', 0);
        $this->assertDatabaseCount('property_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pending_image_cleanup_command_retries_durable_outbox_records(): void
    {
        Storage::fake('public');
        $path = 'properties/orphaned-image.jpg';
        Storage::disk('public')->put($path, 'image');

        PendingFileDeletion::query()->create([
            'disk' => 'public',
            'path' => $path,
            'path_hash' => hash('sha256', $path),
        ]);

        $this->artisan('storage:cleanup-pending')
            ->expectsOutput('Processed 1 pending deletions: 1 deleted, 0 failed.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('pending_file_deletions', 0);
    }

    public function test_view_count_is_incremented_atomically_and_popular_is_ordered(): void
    {
        $lessPopular = Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
            'view_count' => 2,
        ]);
        $popular = Property::factory()->create([
            'user_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
            'view_count' => 10,
        ]);

        $this->postJson("/api/properties/{$lessPopular->id}/view")
            ->assertOk()
            ->assertJsonPath('view_count', 3);

        $this->getJson('/api/properties/popular')
            ->assertOk()
            ->assertJsonPath('0.id', $popular->id);
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'type_id' => $this->type->id,
            'title' => '可靠的測試物件',
            'description' => '測試分層與資料一致性',
            'address' => '台北市信義區測試路 1 號',
            'city' => '台北市',
            'district' => '信義區',
            'lat' => 25.033,
            'lon' => 121.5654,
            'price' => 20000,
            'size' => 30,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'construction_year' => 2020,
            'floor' => 3,
            'total_floors' => 10,
            'lease_type' => 'long',
            'gender_requirement' => 'any',
        ], $overrides);
    }
}
