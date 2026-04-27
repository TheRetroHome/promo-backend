<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Product;
use App\Models\ResidentialComplex;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Минимальный демо-набор: 2 ЖК × 3 корпуса × 30 лотов = 180 товаров.
        ResidentialComplex::factory()
            ->count(2)
            ->has(
                Building::factory()
                    ->count(3)
                    ->has(Product::factory()->count(30))
            )
            ->create();
    }
}
