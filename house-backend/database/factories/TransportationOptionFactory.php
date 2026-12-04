<?php

namespace Database\Factories;

use App\Models\TransportationOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportationOption>
 */
class TransportationOptionFactory extends Factory
{
    public const NAMES = [
        '捷運站',
        '公車站',
        '火車站',
        '高鐵站',
        '交流道',
        '停車場',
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
