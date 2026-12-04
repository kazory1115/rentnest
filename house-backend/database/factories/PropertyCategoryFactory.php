<?php

namespace Database\Factories;

use App\Models\PropertyCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyCategory>
 */
class PropertyCategoryFactory extends Factory
{
    public const CATEGORIES = [
        ['slug' => 'rent', 'name' => '租屋'],
        ['slug' => 'buy', 'name' => '買賣'],
        ['slug' => 'transfer', 'name' => '頂讓'],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->faker->randomElement(self::CATEGORIES);
    }
}
