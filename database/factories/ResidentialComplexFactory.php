<?php

namespace Database\Factories;

use App\Models\ResidentialComplex;
use Illuminate\Database\Eloquent\Factories\Factory;

class ResidentialComplexFactory extends Factory
{
    protected $model = ResidentialComplex::class;

    public function definition(): array
    {
        return [
            'name' => 'ЖК '.fake()->unique()->lastName(),
        ];
    }
}
