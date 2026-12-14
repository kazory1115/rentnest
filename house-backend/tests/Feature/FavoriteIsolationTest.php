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
        $this->getJson('/api/my-favorites/ids')->assertUnauthorized();
        $this->deleteJson("/api/properties/{$property->id}/favorite")->assertUnauthorized();
    }

    public function test_favorite_pages_and_complete_ids_are_scoped_to_the_current_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $properties = Property::factory()->count(11)->create();
        $user->favoriteProperties()->attach($properties->modelKeys());
        $shared = $properties->last();
        $other->favoriteProperties()->attach($shared);
        $otherOnly = Property::factory()->create();
        $other->favoriteProperties()->attach($otherOnly);

        $this->actingAs($user, 'sanctum')->getJson('/api/my-favorites')
            ->assertOk()->assertJsonCount(10, 'data')
            ->assertJsonPath('current_page', 1)->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 11);
        $this->getJson('/api/my-favorites?page=2')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $shared->id)
            ->assertJsonPath('current_page', 2)->assertJsonPath('last_page', 2);
        $this->deleteJson("/api/properties/{$shared->id}/favorite")->assertOk();
        $this->getJson('/api/my-favorites?page=2')
            ->assertOk()->assertJsonCount(0, 'data')
            ->assertJsonPath('current_page', 2)->assertJsonPath('last_page', 1)
            ->assertJsonPath('total', 10);
        $this->getJson('/api/my-favorites?page=1')
            ->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('current_page', 1);
        $this->assertDatabaseHas('user_property_favorites', ['user_id' => $other->id, 'property_id' => $shared->id]);

        $this->actingAs($other, 'sanctum')->getJson('/api/my-favorites/ids')
            ->assertOk()->assertExactJson(['ids' => [$shared->id, $otherOnly->id]]);
        $this->actingAs($user, 'sanctum')->getJson('/api/my-favorites/ids')
            ->assertOk()->assertExactJson(['ids' => $properties->take(10)->modelKeys()]);
    }
}
