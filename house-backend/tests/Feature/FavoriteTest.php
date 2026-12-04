<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_a_favorite_is_idempotent(): void
    {
        $user = User::factory()->seeker()->create();
        $property = $this->createProperty();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/properties/{$property->id}/favorite")
            ->assertOk()
            ->assertJson(['message' => '物件已成功加入收藏！']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/properties/{$property->id}/favorite")
            ->assertOk();

        $this->assertDatabaseCount('user_property_favorites', 1);
        $this->assertDatabaseHas('user_property_favorites', [
            'user_id' => $user->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_user_can_list_and_remove_favorites(): void
    {
        $user = User::factory()->seeker()->create();
        $property = $this->createProperty();
        $user->favoriteProperties()->attach($property->id);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/my-favorites')
            ->assertOk()
            ->assertJsonPath('data.0.id', $property->id)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['images', 'category'],
                ],
            ]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/properties/{$property->id}/favorite")
            ->assertOk()
            ->assertJson(['message' => '物件已從收藏移除。']);

        $this->assertDatabaseMissing('user_property_favorites', [
            'user_id' => $user->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_manage_favorites(): void
    {
        $property = $this->createProperty();

        $this->postJson("/api/properties/{$property->id}/favorite")
            ->assertUnauthorized();
    }

    private function createProperty(): Property
    {
        PropertyCategory::factory()->create();
        PropertyType::factory()->create();

        return Property::factory()->create();
    }
}
