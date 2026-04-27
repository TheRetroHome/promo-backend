<?php

namespace App\Services\Promotion;

use App\Models\PromotionCompatibility;
use Illuminate\Support\Facades\DB;

class CompatibilityRepository
{
    /**
     * Симметричный список смежности: для каждой acции — её совместимые соседи.
     * Внутри храним пары упорядоченно (a < b), здесь раскрываем в обе стороны.
     *
     * @param  array<int, int>  $promotionIds
     * @return array<int, array<int, true>>
     */
    public function adjacencyFor(array $promotionIds): array
    {
        $adj = [];
        foreach ($promotionIds as $id) {
            $adj[(int) $id] = [];
        }

        if (count($promotionIds) < 2) {
            return $adj;
        }

        $rows = DB::table('promotion_compatibilities')
            ->whereIn('promotion_a_id', $promotionIds)
            ->whereIn('promotion_b_id', $promotionIds)
            ->get(['promotion_a_id', 'promotion_b_id']);

        foreach ($rows as $row) {
            $a = (int) $row->promotion_a_id;
            $b = (int) $row->promotion_b_id;

            if (! isset($adj[$a]) || ! isset($adj[$b])) {
                continue;
            }

            $adj[$a][$b] = true;
            $adj[$b][$a] = true;
        }

        return $adj;
    }

    public function pairExists(int $a, int $b): bool
    {
        if ($a === $b) {
            return false;
        }

        [$min, $max] = $a < $b ? [$a, $b] : [$b, $a];

        return DB::table('promotion_compatibilities')
            ->where('promotion_a_id', $min)
            ->where('promotion_b_id', $max)
            ->exists();
    }

    public function setPair(int $a, int $b): void
    {
        if ($a === $b) {
            return;
        }

        [$min, $max] = $a < $b ? [$a, $b] : [$b, $a];

        // Через Eloquent — иначе не сработают observer'ы инвалидации кеша.
        PromotionCompatibility::firstOrCreate([
            'promotion_a_id' => $min,
            'promotion_b_id' => $max,
        ]);
    }

    public function removePair(int $a, int $b): int
    {
        if ($a === $b) {
            return 0;
        }

        [$min, $max] = $a < $b ? [$a, $b] : [$b, $a];

        $row = PromotionCompatibility::query()
            ->where('promotion_a_id', $min)
            ->where('promotion_b_id', $max)
            ->first();

        if ($row === null) {
            return 0;
        }

        $row->delete();

        return 1;
    }
}
