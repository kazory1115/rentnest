<?php

namespace Database\Factories;

use App\Models\Furniture;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Furniture>
 */
class FurnitureFactory extends Factory
{
    public const NAMES = [
        '床',
        '衣櫃',
        '沙發',
        '餐桌',
        '椅子',
        '書桌',
        '電視櫃',
        '鞋櫃',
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
