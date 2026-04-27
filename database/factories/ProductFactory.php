<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'building_id' => Building::factory(),
            'name' => 'Лот №'.fake()->unique()->numberBetween(1, 1_000_000),
            'price' => fake()->numberBetween(3_000_000, 25_000_000),
        ];
    }
}
