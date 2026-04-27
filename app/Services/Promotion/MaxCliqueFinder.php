<?php

namespace App\Services\Promotion;

/**
 * Поиск всех максимальных клик в графе совместимости (Bron–Kerbosch с pivot).
 *
 * Совместимость задана попарно и не обязана быть транзитивной:
 * если A↔B и B↔C, но A не совместима с C — применить вместе все три нельзя.
 * Поэтому для выбора набора одновременно применимых акций нужно
 * максимальное по включению попарно-совместимое подмножество — клика.
 */
class MaxCliqueFinder
{
    /**
     * @param  array<int, array<int, true>>  $adj  список смежности
     * @return array<int, array<int>>  список максимальных клик (каждая — отсортированный массив id)
     */
    public function findAllMaximalCliques(array $adj): array
    {
        $cliques = [];

        $P = [];
        foreach (array_keys($adj) as $v) {
            $P[$v] = true;
        }

        $this->bronKerbosch([], $P, [], $adj, $cliques);

        return $cliques;
    }

    /**
     * @param  array<int, true>  $R
     * @param  array<int, true>  $P
     * @param  array<int, true>  $X
     * @param  array<int, array<int, true>>  $adj
     * @param  array<int, array<int>>  $out
     */
    private function bronKerbosch(array $R, array $P, array $X, array $adj, array &$out): void
    {
        if (empty($P) && empty($X)) {
            $clique = array_keys($R);
            sort($clique);
            $out[] = $clique;

            return;
        }

        $pivot = $this->choosePivot($P, $X, $adj);
        $candidates = $pivot === null ? $P : array_diff_key($P, $adj[$pivot] ?? []);

        foreach (array_keys($candidates) as $v) {
            if (! isset($P[$v])) {
                continue;
            }

            $neighbours = $adj[$v] ?? [];

            $this->bronKerbosch(
                $R + [$v => true],
                array_intersect_key($P, $neighbours),
                array_intersect_key($X, $neighbours),
                $adj,
                $out,
            );

            unset($P[$v]);
            $X[$v] = true;
        }
    }

    /**
     * @param  array<int, true>  $P
     * @param  array<int, true>  $X
     * @param  array<int, array<int, true>>  $adj
     */
    private function choosePivot(array $P, array $X, array $adj): ?int
    {
        $union = $P + $X;
        if (empty($union)) {
            return null;
        }

        $best = null;
        $bestScore = -1;

        foreach (array_keys($union) as $v) {
            $score = count(array_intersect_key($adj[$v] ?? [], $P));
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $v;
            }
        }

        return $best;
    }
}
