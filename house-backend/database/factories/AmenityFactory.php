<?php

namespace Database\Factories;

use App\Models\Amenity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Amenity>
 */
class AmenityFactory extends Factory
{
    public const NAMES = [
        '電視',
        '冰箱',
        '冷氣',
        '洗衣機',
        '熱水器',
        '瓦斯爐',
        '抽油煙機',
        '微波爐',
        '烘衣機',
        '飲水機',
        '網路',
        '第四台',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement(self::NAMES),
        ];
    }
}
