<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $taiwanLocations = [
            ['city' => '台北市', 'district' => '大安區', 'lat_min' => 25.02, 'lat_max' => 25.04, 'lon_min' => 121.53, 'lon_max' => 121.55],
            ['city' => '台北市', 'district' => '信義區', 'lat_min' => 25.03, 'lat_max' => 25.05, 'lon_min' => 121.56, 'lon_max' => 121.58],
            ['city' => '台北市', 'district' => '中正區', 'lat_min' => 25.03, 'lat_max' => 25.04, 'lon_min' => 121.51, 'lon_max' => 121.53],

            ['city' => '新北市', 'district' => '板橋區', 'lat_min' => 25.00, 'lat_max' => 25.02, 'lon_min' => 121.44, 'lon_max' => 121.46],
            ['city' => '新北市', 'district' => '新店區', 'lat_min' => 24.97, 'lat_max' => 24.99, 'lon_min' => 121.53, 'lon_max' => 121.55],
            ['city' => '新北市', 'district' => '三重區', 'lat_min' => 25.06, 'lat_max' => 25.08, 'lon_min' => 121.48, 'lon_max' => 121.50],

            ['city' => '台中市', 'district' => '西屯區', 'lat_min' => 24.15, 'lat_max' => 24.17, 'lon_min' => 120.63, 'lon_max' => 120.65],
            ['city' => '台中市', 'district' => '北屯區', 'lat_min' => 24.16, 'lat_max' => 24.18, 'lon_min' => 120.67, 'lon_max' => 120.69],
            ['city' => '台中市', 'district' => '南屯區', 'lat_min' => 24.14, 'lat_max' => 24.16, 'lon_min' => 120.62, 'lon_max' => 120.64],

            ['city' => '高雄市', 'district' => '左營區', 'lat_min' => 22.68, 'lat_max' => 22.70, 'lon_min' => 120.29, 'lon_max' => 120.31],
            ['city' => '高雄市', 'district' => '三民區', 'lat_min' => 22.63, 'lat_max' => 22.65, 'lon_min' => 120.30, 'lon_max' => 120.32],
            ['city' => '高雄市', 'district' => '苓雅區', 'lat_min' => 22.63, 'lat_max' => 22.65, 'lon_min' => 120.31, 'lon_max' => 120.33],

            ['city' => '台南市', 'district' => '中西區', 'lat_min' => 22.98, 'lat_max' => 23.00, 'lon_min' => 120.19, 'lon_max' => 120.21],
            ['city' => '台南市', 'district' => '東區', 'lat_min' => 22.98, 'lat_max' => 23.00, 'lon_min' => 120.22, 'lon_max' => 120.24],
            ['city' => '台南市', 'district' => '南區', 'lat_min' => 22.96, 'lat_max' => 22.98, 'lon_min' => 120.19, 'lon_max' => 120.21],
        ];

        // 隨機選一個地點
        $location = $this->faker->randomElement($taiwanLocations);

        $city = $location['city'];
        $district = $location['district'];
        $address = $city.$district.$this->faker->streetAddress();

        // 隨機生成經緯度
        $latitude = $this->faker->latitude($location['lat_min'], $location['lat_max']);
        $longitude = $this->faker->longitude($location['lon_min'], $location['lon_max']);

        // Keep the factory usable in isolated tests without requiring the full
        // production seeder to run first.
        $category = PropertyCategory::query()->inRandomOrder()->first()
            ?? PropertyCategory::factory()->create(['name' => '租賃', 'slug' => 'rent']);
        $type = PropertyType::query()->inRandomOrder()->first()
            ?? PropertyType::factory()->create(['name' => '套房']);
        $size = $this->faker->numberBetween(10, 100);
        $floor = $this->faker->numberBetween(1, 50);
        $adjective = $this->faker->randomElement(['精美', '優質', '舒適', '溫馨', '交通便利', '超值', '全新裝潢']);

        // Base data common to all types
        $data = [
            'user_id' => User::factory(),
            'category_id' => $category->id,
            'title' => "【展示】{$district}{$adjective}{$type->name}",
            'description' => '此為 RentNest 虛構展示物件，地址與地圖座標僅供介面測試。'.$this->faker->realText(maxNbChars: 100),
            'address' => $address,
            'city' => $city,
            'district' => $district,
            'lon' => $longitude,
            'lat' => $latitude,
            'type_id' => $type->id,
            'size' => $size,
            'bedrooms' => $this->faker->numberBetween(1, 5),
            'bathrooms' => $this->faker->numberBetween(1, 3),
            'construction_year' => $this->faker->year(),
            'floor' => $floor,
            'total_floors' => $this->faker->numberBetween($floor, 60),
            'view_count' => $this->faker->numberBetween(0, 1000),

            // Initialize all type-specific fields to null
            'price' => null,
            'lease_type' => null,
            'move_in_date' => null,
            'gender_requirement' => null,
            'price_per_ping' => null,
            'monthly_rent' => null,
            'business_type' => null,
            'included_equipment' => null,
            'reason_for_transfer' => null,
        ];

        // Add data based on property type
        // Assuming type names are '租賃', '買賣', '頂讓'
        switch ($category->name) {
            case '買賣':
                $price = $this->faker->numberBetween(300, 5000) * 10000;
                $data['price'] = $price;
                $data['price_per_ping'] = round($price / $size, 2);
                break;

            case '頂讓':
                $data['price'] = $this->faker->numberBetween(50, 500) * 10000; // Transfer fee
                $data['monthly_rent'] = $this->faker->numberBetween(15000, 100000);
                $data['business_type'] = $this->faker->randomElement(['咖啡廳', '餐廳', '服飾店', '美容美髮', '辦公室']);
                $data['included_equipment'] = $this->faker->randomElement([
                    '冰箱、冷氣、收銀機、桌椅',
                    '烤箱、咖啡機、櫃檯設備',
                    'POS 系統、展示櫃、貨架',
                    '桌椅、廚具、燈光音響',
                ]).'等';
                $data['reason_for_transfer'] = $this->faker->randomElement(['業主退休', '家庭因素', '另有發展', '健康因素']);
                break;

            case '租賃':
            default:
                $data['price'] = $this->faker->numberBetween(5000, 50000);
                $data['lease_type'] = $this->faker->randomElement(['short', 'long']);
                $data['move_in_date'] = $this->faker->dateTimeBetween('now', '+1 year');
                $data['gender_requirement'] = $this->faker->randomElement(['any', 'male', 'female']);
                break;
        }

        return $data;
    }
}
