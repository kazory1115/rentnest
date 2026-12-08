<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorite_lists_and_removals_are_isolated_between_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $ownFavorite = Property::factory()->create();
        $otherFavorite = Property::factory()->create();
        $user->favoriteProperties()->attach($ownFavorite);
        $other->favoriteProperties()->attach($otherFavorite);

        $this->actingAs($user, 'sanctum')->getJson('/api/my-favorites')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownFavorite->id);
        $this->deleteJson("/api/properties/{$otherFavorite->id}/favorite")->assertOk();
        $this->deleteJson("/api/properties/{$otherFavorite->id}/favorite")->assertOk();
        $this->assertDatabaseHas('user_property_favorites', ['user_id' => $other->id, 'property_id' => $otherFavorite->id]);
        $this->assertDatabaseHas('user_property_favorites', ['user_id' => $user->id, 'property_id' => $ownFavorite->id]);
    }

    public function test_guests_cannot_list_or_remove_favorites(): void
    {
        $property = Property::factory()->create();
        $this->getJson('/api/my-favorites')->assertUnauthorized();
        $this->deleteJson("/api/properties/{$property->id}/favorite")->assertUnauthorized();
    }
}
