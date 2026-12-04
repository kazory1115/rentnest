<?php

namespace Database\Factories;

use App\Models\LivingConvenience;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LivingConvenience>
 */
class LivingConvenienceFactory extends Factory
{
    public const NAMES = [
        '近便利商店',
        '近超市',
        '近公園',
        '近學校',
        '近醫院',
        '近夜市',
        '近百貨公司',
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
