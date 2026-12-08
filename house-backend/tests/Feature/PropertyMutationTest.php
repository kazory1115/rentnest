<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PropertyMutationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_another_owner_cannot_delete_a_property(): void
    {
        $property = Property::factory()->create();
        $this->actingAs(User::factory()->owner()->create(), 'sanctum')
            ->deleteJson("/api/properties/{$property->id}")->assertForbidden();
        $this->assertDatabaseHas('properties', ['id' => $property->id]);
    }

    public function test_owner_lists_do_not_leak_other_owners_properties(): void
    {
        $owner = User::factory()->owner()->create();
        $owned = Property::factory()->count(2)->create(['user_id' => $owner->id]);
        $other = Property::factory()->create();
        $response = $this->actingAs($owner, 'sanctum')->getJson('/api/my-properties?limit=1')
            ->assertOk()->assertJsonPath('total', 2)->assertJsonCount(1, 'data');
        $this->assertContains($response->json('data.0.id'), $owned->modelKeys());
        $this->assertNotContains($other->id, $response->json('data.*.id'));
    }

    public function test_admin_can_edit_another_owners_property_without_changing_ownership_or_views(): void
    {
        $property = Property::factory()->create(['construction_year' => 2020, 'floor' => 2, 'total_floors' => 5, 'view_count' => 7]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')->putJson("/api/properties/{$property->id}", $this->payload($property, [
            'title' => 'Admin correction', 'user_id' => $admin->id, 'view_count' => 99999,
        ]))->assertOk()->assertJsonPath('property.title', 'Admin correction');

        $this->assertSame($property->user_id, $property->fresh()->user_id);
        $this->assertSame(7, $property->fresh()->view_count);
    }

    public function test_an_image_from_another_property_cannot_be_deleted_during_update(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->create(['user_id' => $owner->id]);
        $other = Property::factory()->create();
        $image = $other->images()->create(['image_path' => '/storage/other.jpg']);

        $this->actingAs($owner, 'sanctum')->putJson("/api/properties/{$property->id}", $this->payload($property, [
            'delete_images' => [$image->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors('delete_images.0');

        $this->assertDatabaseHas('property_images', ['id' => $image->id, 'property_id' => $other->id]);
    }

    public function test_a_full_gallery_can_replace_one_photo_without_exceeding_capacity(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->create(['user_id' => $owner->id]);
        foreach (range(1, 5) as $index) {
            $path = "properties/{$property->id}/{$index}.jpg";
            Storage::disk('public')->put($path, 'image');
            $property->images()->create(['image_path' => '/storage/'.$path]);
        }
        $removed = $property->images()->firstOrFail();

        $this->actingAs($owner, 'sanctum')->putJson("/api/properties/{$property->id}", $this->payload($property, [
            'delete_images' => [$removed->id],
            'images' => [UploadedFile::fake()->create('replacement.jpg', 10, 'image/jpeg')],
        ]))->assertOk()->assertJsonCount(5, 'property.images');

        $this->assertDatabaseMissing('property_images', ['id' => $removed->id]);
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $removed->image_path));
        $this->assertCount(5, Storage::disk('public')->allFiles());
    }

    public function test_failed_photo_replacement_restores_the_original_property_relations_and_file(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->create(['user_id' => $owner->id, 'title' => 'Original title']);
        $feature = Feature::factory()->create();
        $property->features()->attach($feature);
        $path = "properties/{$property->id}/original.jpg";
        Storage::disk('public')->put($path, 'original');
        $image = $property->images()->create(['image_path' => '/storage/'.$path]);
        PropertyImage::creating(static function (): never {
            throw new RuntimeException('Replacement insert failed');
        });
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($owner, 'sanctum')->putJson("/api/properties/{$property->id}", $this->payload($property, [
                'title' => 'Must roll back', 'delete_images' => [$image->id], 'feature_ids' => [],
                'images' => [UploadedFile::fake()->create('replacement.jpg', 10, 'image/jpeg')],
            ]));
            $this->fail('The replacement should fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Replacement insert failed', $exception->getMessage());
        } finally {
            Event::forget('eloquent.creating: '.PropertyImage::class);
        }

        $this->assertSame('Original title', $property->fresh()->title);
        $this->assertDatabaseHas('property_feature', ['property_id' => $property->id, 'feature_id' => $feature->id]);
        $this->assertDatabaseHas('property_images', ['id' => $image->id]);
        $this->assertDatabaseCount('pending_file_deletions', 0);
        $this->assertSame([$path], Storage::disk('public')->allFiles());
    }

    private function payload(Property $property, array $overrides = []): array
    {
        return array_merge($property->only([
            'category_id', 'type_id', 'title', 'address', 'city', 'district',
            'lat', 'lon', 'price', 'size', 'bedrooms', 'bathrooms',
        ]), $overrides);
    }
}
