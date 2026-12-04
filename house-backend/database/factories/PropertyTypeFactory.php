<?php

namespace Database\Factories;

use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyType>
 */
class PropertyTypeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PropertyType::class;

    public const TYPES = [
        '套房',
        '雅房',
        '整層住家',
        '公寓',
        '電梯大樓',
        '透天',
        '別墅',
        '豪宅',
        '辦公室',
        '工作室',
        '店面',
        '餐飲店面',
        '倉庫',
        '工廠',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement(self::TYPES),
        ];
    }
}
