<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\ResidentialComplex;
use Illuminate\Database\Eloquent\Factories\Factory;

class BuildingFactory extends Factory
{
    protected $model = Building::class;

    public function definition(): array
    {
        return [
            'residential_complex_id' => ResidentialComplex::factory(),
            'name' => 'Корпус '.fake()->numberBetween(1, 30),
        ];
    }
}
