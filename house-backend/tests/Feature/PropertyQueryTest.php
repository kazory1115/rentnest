<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Feature;
use App\Models\Furniture;
use App\Models\IdentityRequirement;
use App\Models\LivingConvenience;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\TransportationOption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PropertyQueryTest extends TestCase
{
    use RefreshDatabase;

    private array $listings;

    protected function setUp(): void
    {
        parent::setUp();
        $owner = User::factory()->owner()->create();
        $category = PropertyCategory::factory()->create(['name' => '租賃', 'slug' => 'rent']);
        $type = PropertyType::factory()->create();
        $common = [
            'user_id' => $owner->id, 'category_id' => $category->id, 'type_id' => $type->id,
            'title' => '公園旁套房', 'address' => '測試路 1 號', 'description' => '採光良好',
            'city' => '台北市', 'district' => '大安區', 'price' => 20000, 'size' => 25,
            'bedrooms' => 2, 'bathrooms' => 1, 'construction_year' => 2020,
            'floor' => 3, 'total_floors' => 6, 'lease_type' => 'long', 'gender_requirement' => 'any',
            'move_in_date' => '2026-12-15', 'created_at' => '2026-12-03 12:00:00',
        ];
        $this->listings = [
            'target' => Property::factory()->create($common),
            'large' => Property::factory()->create(array_merge($common, [
                'title' => '大坪數公寓', 'address' => '信義路 2 號', 'description' => '寬敞空間',
                'district' => '信義區', 'price' => 45000, 'size' => 50, 'bedrooms' => 4, 'bathrooms' => 2,
                'construction_year' => 2010, 'floor' => 10, 'total_floors' => 12,
                'move_in_date' => '2027-01-01', 'created_at' => '2026-12-02 12:00:00',
            ])),
            'small' => Property::factory()->create(array_merge($common, [
                'title' => '短租雅房', 'address' => '板橋路 3 號', 'description' => '簡約空間',
                'city' => '新北市', 'district' => '板橋區', 'price' => 10000, 'size' => 15,
                'bedrooms' => 1, 'construction_year' => 2000, 'floor' => 1, 'lease_type' => 'short',
                'gender_requirement' => 'female', 'move_in_date' => '2026-12-01', 'created_at' => '2026-12-01 12:00:00',
            ])),
        ];
    }

    public static function filters(): array
    {
        return [
            'title search' => [['keyword' => '公園旁'], ['target']],
            'address search' => [['keyword' => '測試路'], ['target']],
            'description search' => [['keyword' => '採光'], ['target']],
            'comma separated cities' => [['cities' => ' 台北市, ,新北市 '], ['target', 'large', 'small']],
            'district selection' => [['districts' => ['大安區']], ['target']],
            'inclusive price limits' => [['price_range' => '10000,20000'], ['target', 'small']],
            'bounded area' => [['area_range' => '20-30'], ['target']],
            'area without upper limit' => [['area_range' => '30-'], ['large']],
            'area without lower limit' => [['area_range' => '-20'], ['small']],
            'minimum rooms' => [['bedrooms' => 3, 'bathrooms' => 2], ['large']],
            'construction years' => [['construction_year_min' => 2015, 'construction_year_max' => 2025], ['target']],
            'floor range' => [['floor_min' => 2, 'floor_max' => 5], ['target']],
            'lease type' => [['lease_type' => 'short'], ['small']],
            'move in deadline' => [['move_in_date' => '2026-12-15'], ['target', 'small']],
            'gender requirement' => [['gender_requirement' => 'female'], ['small']],
        ];
    }

    #[DataProvider('filters')]
    public function test_filters_return_only_matching_properties(array $query, array $expected): void
    {
        $response = $this->getJson('/api/properties?'.http_build_query($query))->assertOk();
        $cards = $this->getJson('/api/properties?'.http_build_query($query + ['view' => 'card']))->assertOk();

        $this->assertEqualsCanonicalizing(
            array_map(fn (string $key) => $this->listings[$key]->id, $expected),
            $response->json('data.*.id'),
        );
        $this->assertSame($response->json('data.*.id'), $cards->json('data.*.id'));
    }

    public static function relations(): array
    {
        return [
            ['features', Feature::class, 'features'],
            ['amenities', Amenity::class, 'amenities'],
            ['furniture', Furniture::class, 'furniture'],
            ['living_conveniences', LivingConvenience::class, 'livingConveniences'],
            ['transportation_options', TransportationOption::class, 'transportationOptions'],
            ['identity_requirement_ids', IdentityRequirement::class, 'identityRequirements'],
        ];
    }

    #[DataProvider('relations')]
    public function test_relationship_filters_exclude_unrelated_properties(string $filter, string $modelClass, string $relation): void
    {
        $selected = $modelClass::query()->forceCreate(['name' => 'Selected option']);
        $other = $modelClass::query()->forceCreate(['name' => 'Other option']);
        $this->listings['target']->{$relation}()->attach($selected);
        $this->listings['large']->{$relation}()->attach($other);

        $this->getJson('/api/properties?'.http_build_query([$filter => (string) $selected->id]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->listings['target']->id);
        $this->getJson('/api/properties?'.http_build_query([$filter => (string) $selected->id, 'view' => 'card']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->listings['target']->id);
    }

    public static function invalidFilters(): array
    {
        return [
            [['limit' => 0], 'limit'], [['limit' => 101], 'limit'], [['page' => 0], 'page'],
            [['price_range' => '20000,10000'], 'price_range.1'],
            [['area_range' => '-'], 'area_range'], [['area_range' => 'invalid'], 'area_range'],
            [['type_id' => 999999], 'type_id'], [['floor_min' => 10, 'floor_max' => 2], 'floor_max'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_return_validation_errors(array $query, string $field): void
    {
        $this->getJson('/api/properties?'.http_build_query($query))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_pagination_preserves_limits_and_returns_newest_first(): void
    {
        $firstPage = $this->getJson('/api/properties?limit=2')->assertOk()
            ->assertJsonPath('total', 3)->assertJsonPath('last_page', 2)->assertJsonCount(2, 'data');
        $this->assertSame([$this->listings['target']->id, $this->listings['large']->id], $firstPage->json('data.*.id'));
        $this->assertStringContainsString('limit=2', $firstPage->json('next_page_url'));
        $this->getJson('/api/properties?limit=2&page=2')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->listings['small']->id);
    }
}
