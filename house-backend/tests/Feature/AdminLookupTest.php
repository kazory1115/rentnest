<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Feature;
use App\Models\Furniture;
use App\Models\LivingConvenience;
use App\Models\PropertyCategory;
use App\Models\TransportationOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminLookupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, class-string<Model>, string, string, string, string}>
     */
    public static function lookupResources(): array
    {
        return [
            'amenities' => [
                '/api/admin/amenities',
                Amenity::class,
                'amenity',
                'Amenity created successfully',
                'Amenity updated successfully',
                '設備刪除成功',
            ],
            'features' => [
                '/api/admin/features',
                Feature::class,
                'feature',
                'Feature created successfully',
                'Feature updated successfully',
                '特色刪除成功',
            ],
            'furniture' => [
                '/api/admin/furniture',
                Furniture::class,
                'furniture',
                'Furniture created successfully',
                'Furniture updated successfully',
                '傢俱刪除成功',
            ],
            'living conveniences' => [
                '/api/admin/living-conveniences',
                LivingConvenience::class,
                'living_convenience',
                'Living convenience created successfully',
                'Living convenience updated successfully',
                '生活機能刪除成功',
            ],
            'transportation options' => [
                '/api/admin/transportation-options',
                TransportationOption::class,
                'transportation_option',
                'Transportation option created successfully',
                'Transportation option updated successfully',
                '交通選項刪除成功',
            ],
        ];
    }

    public function test_public_lookup_catalog_endpoints_preserve_their_json_contract(): void
    {
        $category = PropertyCategory::factory()->create([
            'name' => '契約測試分類',
            'slug' => 'contract-category',
        ]);

        $this->getJson('/api/attributes')
            ->assertOk()
            ->assertJsonStructure([
                'amenities',
                'features',
                'furniture',
                'living_conveniences',
                'transportation_options',
                'property_types',
                'property_categories',
                'lease_types',
                'gender_requirements',
                'identity_requirements',
            ])
            ->assertJsonFragment([
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ]);

        $this->getJson('/api/property-categories')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ]);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    #[DataProvider('lookupResources')]
    public function test_admin_lookup_crud_preserves_contract_and_validates_unique_names(
        string $endpoint,
        string $modelClass,
        string $resourceKey,
        string $createdMessage,
        string $updatedMessage,
        string $deletedMessage,
    ): void {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $name = "contract-{$resourceKey}";
        $otherName = "other-{$resourceKey}";

        $created = $this->postJson($endpoint, [
            'name' => $name,
            'unvalidated_field' => 'must-not-be-persisted',
        ]);

        $created
            ->assertCreated()
            ->assertJsonPath('message', $createdMessage)
            ->assertJsonPath("{$resourceKey}.name", $name)
            ->assertJsonMissing(['unvalidated_field' => 'must-not-be-persisted']);

        $lookup = $modelClass::query()->where('name', $name)->firstOrFail();

        $this->getJson("{$endpoint}/{$lookup->getRouteKey()}")
            ->assertOk()
            ->assertJsonPath('name', $name);

        $this->putJson("{$endpoint}/{$lookup->getRouteKey()}", ['name' => $name])
            ->assertOk()
            ->assertJsonPath('message', $updatedMessage)
            ->assertJsonPath("{$resourceKey}.name", $name);

        $this->postJson($endpoint, ['name' => $name])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['name']])
            ->assertJsonMissingPath('message');

        $this->postJson($endpoint, ['name' => $otherName])->assertCreated();

        $this->putJson("{$endpoint}/{$lookup->getRouteKey()}", ['name' => $otherName])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['name']]);

        $this->getJson($endpoint)
            ->assertOk()
            ->assertJsonFragment(['name' => $name])
            ->assertJsonFragment(['name' => $otherName]);

        $this->deleteJson("{$endpoint}/{$lookup->getRouteKey()}")
            ->assertOk()
            ->assertExactJson(['message' => $deletedMessage]);

        $this->assertDatabaseMissing($lookup->getTable(), ['id' => $lookup->getKey()]);
    }
}
