<?php

namespace App\Services\Promotion;

use App\Enums\AdjustmentType;
use App\Enums\PromotionType;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class OfferCalculator
{
    public function __construct(
        private readonly PromotionResolver $resolver,
        private readonly CompatibilityRepository $compat,
        private readonly MaxCliqueFinder $cliques,
    ) {
    }

    public function calculate(Product $product, ?Carbon $moment = null): array
    {
        $moment = $moment ?? Carbon::now();
        $original = (float) $product->price;

        $promotions = $this->resolver->activeForProduct($product, $moment);

        if ($promotions->isEmpty()) {
            return $this->emptyOffer($product, $original);
        }

        $ids = $promotions->pluck('id')->map(fn ($id) => (int) $id)->all();
        $adj = $this->compat->adjacencyFor($ids);
        $maximal = $this->cliques->findAllMaximalCliques($adj);

        // Среди всех максимальных клик выбираем ту, что даёт минимальную итоговую цену.
        // Если в графе нет ни одной клики (что невозможно: одиночные вершины — клики), берём пустой набор.
        $best = null;
        foreach ($maximal as $clique) {
            $applied = $promotions->whereIn('id', $clique)->values();
            $candidate = $this->apply($original, $applied);

            if ($best === null || $candidate['final_price'] < $best['final_price']) {
                $best = $candidate;
            }
        }

        if ($best === null) {
            return $this->emptyOffer($product, $original);
        }

        return [
            'product_id' => $product->id,
            'original_price' => round($original, 2),
            'final_price' => $best['final_price'],
            'currency' => 'RUB',
            'applied_promotions' => $best['trace'],
            'calculated_at' => $moment->toIso8601String(),
        ];
    }

    private function emptyOffer(Product $product, float $original): array
    {
        return [
            'product_id' => $product->id,
            'original_price' => round($original, 2),
            'final_price' => round($original, 2),
            'currency' => 'RUB',
            'applied_promotions' => [],
            'calculated_at' => Carbon::now()->toIso8601String(),
        ];
    }

    /**
     * Логика применения скидок.
     *
     * 1) Все процентные акции применяются "параллельно" — каждая считается
     *    от исходной цены, дельты суммируются. Это и есть правильный
     *    маркетинговый порядок: иначе получится "скидка на скидку".
     * 2) Затем последовательно (по убыванию id) накладываются абсолютные.
     * 3) Цена не уходит в минус — обрезаем по нулю.
     */
    private function apply(float $original, Collection $promotions): array
    {
        $percents = $promotions->filter(fn (Promotion $p) =>
            $p->type === PromotionType::Price
            && $p->adjustment_type === AdjustmentType::Percent
        )->sortByDesc('id')->values();

        $absolutes = $promotions->filter(fn (Promotion $p) =>
            $p->type === PromotionType::Price
            && $p->adjustment_type === AdjustmentType::Absolute
        )->sortByDesc('id')->values();

        $infos = $promotions->filter(fn (Promotion $p) => $p->type === PromotionType::Info);

        $price = $original;
        $trace = [];

        $percentDelta = 0.0;
        foreach ($percents as $p) {
            $value = (float) $p->adjustment_value;
            $delta = $original * $value / 100.0;
            $percentDelta += $delta;

            $trace[] = [
                'promotion_id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->value,
                'adjustment_type' => $p->adjustment_type->value,
                'adjustment_value' => $value,
                'delta' => round($delta, 2),
                'note' => 'процент берётся от исходной цены',
            ];
        }
        $price = $original + $percentDelta;

        foreach ($absolutes as $p) {
            $value = (float) $p->adjustment_value;
            $price += $value;

            $trace[] = [
                'promotion_id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->value,
                'adjustment_type' => $p->adjustment_type->value,
                'adjustment_value' => $value,
                'delta' => round($value, 2),
            ];
        }

        foreach ($infos as $p) {
            $trace[] = [
                'promotion_id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->value,
                'adjustment_type' => null,
                'adjustment_value' => null,
                'delta' => 0.0,
            ];
        }

        $final = max(0.0, round($price, 2));

        return [
            'final_price' => $final,
            'trace' => $trace,
        ];
    }
}
