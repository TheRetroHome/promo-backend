<?php

namespace Database\Factories;

use App\Enums\AdjustmentType;
use App\Enums\PromotionType;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

class PromotionFactory extends Factory
{
    protected $model = Promotion::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-10 days', '+1 day');
        $end = fake()->dateTimeBetween($start, '+90 days');

        return [
            'name' => 'Акция '.fake()->unique()->words(2, true),
            'type' => PromotionType::Price,
            'adjustment_type' => fake()->randomElement([AdjustmentType::Absolute, AdjustmentType::Percent]),
            'adjustment_value' => fake()->numberBetween(1, 15),
            'starts_at' => $start,
            'ends_at' => $end,
            'is_active' => true,
        ];
    }

    public function info(): static
    {
        return $this->state(fn () => [
            'type' => PromotionType::Info,
            'adjustment_type' => null,
            'adjustment_value' => null,
        ]);
    }

    public function percent(float $value): static
    {
        return $this->state(fn () => [
            'type' => PromotionType::Price,
            'adjustment_type' => AdjustmentType::Percent,
            'adjustment_value' => $value,
        ]);
    }

    public function absolute(float $value): static
    {
        return $this->state(fn () => [
            'type' => PromotionType::Price,
            'adjustment_type' => AdjustmentType::Absolute,
            'adjustment_value' => $value,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
