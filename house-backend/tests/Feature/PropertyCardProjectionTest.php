<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PropertyCardProjectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_list_projection_on_twelve_properties_with_multiple_photos(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->travelTo(now()->setDate(2026, 12, 14)->startOfDay());
        $owner = User::factory()->owner()->create([
            'name' => '測試屋主',
            'phone_number' => '0912345678',
            'line_id' => 'owner_contact',
            'introduction' => '屋主簡介',
        ]);
        $category = PropertyCategory::factory()->create(['name' => '租賃', 'slug' => 'rent']);
        $type = PropertyType::factory()->create(['name' => '套房']);
        $amenity = Amenity::query()->forceCreate(['name' => '洗衣機']);
        $expected = [];

        for ($number = 1; $number <= 12; $number++) {
            $listing = Property::factory()->create([
                'user_id' => $owner->id,
                'category_id' => $category->id,
                'type_id' => $type->id,
                'title' => sprintf('固定測例 %02d', $number),
                'address' => '測試路 1 號',
                'description' => str_repeat('詳細房源資料。', 12),
                'city' => '台北市',
                'district' => '大安區',
                'price' => 20000,
                'size' => 25,
                'lat' => 25.03,
                'lon' => 121.55,
                'bedrooms' => 2,
                'bathrooms' => 1,
                'construction_year' => 2020,
                'floor' => 3,
                'total_floors' => 6,
                'lease_type' => 'long',
                'gender_requirement' => 'any',
                'move_in_date' => '2026-12-15',
                'view_count' => $number,
                'created_at' => now()->subHours($number),
            ]);
            $listing->amenities()->attach($amenity);
            $listing->images()->createMany(array_map(fn (int $photo) => [
                'image_path' => "fixtures/{$number}/{$photo}.webp",
                'order' => 5 - $photo,
            ], range(1, 4)));
            $expected[] = $listing->id;
        }

        [$legacy, $legacyQueries] = $this->measure('/api/properties?page=1&limit=12&cities=台北市');
        $this->assertCount(12, $legacyQueries);
        $this->assertSame($expected, $legacy->json('data.*.id'));
        $legacy->assertJsonCount(4, 'data.0.images')->assertJsonPath('data.0.amenities.0.name', '洗衣機');
        $legacy->assertJsonPath('data.0.user.phone_number', '0912345678');

        [$cards, $cardQueries] = $this->measure('/api/properties?page=1&limit=12&cities=台北市&view=card');
        [, $oneCardQueries] = $this->measure('/api/properties?page=1&limit=1&cities=台北市&view=card');
        $this->assertCount(4, $cardQueries);
        $this->assertCount(count($cardQueries), $oneCardQueries);
        $this->assertLessThan(strlen($legacy->getContent()), strlen($cards->getContent()));
        $this->assertSame($expected, $cards->json('data.*.id'));
        $this->assertSame($expected, $this->getJson('/api/properties?cities[]=臺北市&view=card')
            ->assertOk()->json('data.*.id'));

        foreach (['current_page', 'last_page', 'total', 'per_page'] as $field) {
            $this->assertSame($legacy->json($field), $cards->json($field));
        }
        $cardFields = array_flip([
            'id', 'title', 'city', 'district', 'bedrooms', 'bathrooms', 'size', 'price',
            'view_count', 'is_newly_listed',
        ]);
        foreach ($legacy->json('data') as $index => $property) {
            $expectedCard = array_intersect_key($property, $cardFields) + [
                'category' => array_intersect_key($property['category'], array_flip(['id', 'name', 'slug'])),
                'images' => [['image_path' => $property['images'][0]['image_path']]],
            ];
            $this->assertEquals($expectedCard, $cards->json("data.{$index}"));
        }

        $this->getJson('/api/properties?limit=5&page=2&cities=台北市&view=card')->assertOk()
            ->assertJsonPath('data.0.id', $expected[5])->assertJsonCount(5, 'data')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 3)
            ->assertJsonPath('total', 12)
            ->assertJsonPath('per_page', 5)
            ->assertJsonPath('next_page_url', fn (string $url) => str_contains($url, 'view=card'));

        $id = $expected[0];
        $this->getJson("/api/properties/{$id}")->assertOk()
            ->assertJsonCount(4, 'images')
            ->assertJsonPath('amenities.0.name', '洗衣機')
            ->assertJsonPath('user.line_id', 'owner_contact')
            ->assertJsonMissingPath('user.email')
            ->assertJsonMissingPath('user.role')
            ->assertJsonStructure([
                'features', 'furniture', 'living_conveniences', 'transportation_options',
                'identity_requirements', 'type', 'category',
            ]);
        $this->getJson('/api/properties/999999')->assertNotFound();

        $popular = $this->getJson('/api/properties/popular')->assertOk()->assertJsonCount(6);
        $popularCards = $this->getJson('/api/properties/popular?view=card')->assertOk()->assertJsonCount(6);
        $this->assertSame(array_slice(array_reverse($expected), 0, 6), $popularCards->json('*.id'));
        $this->assertSame($popular->json('*.id'), $popularCards->json('*.id'));
        $popular->assertJsonCount(4, '0.images')->assertJsonPath('0.user.line_id', 'owner_contact');
        $popularCards->assertJsonMissingPath('0.user')->assertJsonCount(1, '0.images');

        Property::findOrFail($id)->images()->delete();
        $this->getJson('/api/properties?view=card&limit=1')->assertOk()->assertJsonPath('data.0.images', []);
        $this->getJson('/api/properties?view=unknown')->assertUnprocessable()->assertJsonValidationErrors('view');
        $this->getJson('/api/properties/popular?view=unknown')->assertUnprocessable()->assertJsonValidationErrors('view');

        $other = User::factory()->owner()->create();
        $this->actingAs($other, 'sanctum')->getJson('/api/my-properties?view=card')
            ->assertOk()->assertJsonPath('total', 0);
        $this->actingAs($owner, 'sanctum')->getJson('/api/my-properties?view=card')
            ->assertOk()->assertJsonPath('total', 12)
            ->assertJsonPath('data.0.amenities.0.name', '洗衣機')
            ->assertJsonPath('data.0.user.phone_number', '0912345678');
    }

    /** @return array{TestResponse, array} */
    private function measure(string $url): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $response = $this->getJson($url)->assertOk();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }

        if (getenv('PROPERTY_CARD_PROFILE') === '1') {
            fwrite(STDERR, sprintf("\n%s · %d SQL · %d JSON bytes\n", $url, count($queries), strlen($response->getContent())));
            foreach ($queries as ['query' => $sql, 'bindings' => $bindings]) {
                $plan = DB::select('EXPLAIN QUERY PLAN '.$sql, $bindings);
                fwrite(STDERR, $sql."\n  ".implode(' | ', array_column($plan, 'detail'))."\n");
            }
        }

        return [$response, $queries];
    }
}
