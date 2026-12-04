<?php

namespace Database\Factories;

use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    public const NAMES = [
        '可開伙',
        '有陽台',
        '寵物友善',
        '近捷運',
        '近公車站',
        '有電梯',
        '獨立衛浴',
        '獨立廚房',
        '24小時警衛',
        '健身房',
        '游泳池',
        '停車位',
        '垃圾集中處理',
        '管理員',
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
