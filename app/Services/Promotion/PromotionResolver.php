<?php

namespace App\Services\Promotion;

use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Достаёт акции, применимые к товару: учитывает три способа привязки
 * (product / building / residential_complex) и убирает дубли,
 * если товар попал под акцию сразу несколькими путями.
 */
class PromotionResolver
{
    public function activeForProduct(Product $product, Carbon $moment): Collection
    {
        $product->loadMissing('building:id,residential_complex_id');
        $rcId = $product->building?->residential_complex_id;

        return Promotion::query()
            ->activeOn($moment)
            ->whereExists(function ($query) use ($product, $rcId) {
                $query->select(DB::raw(1))
                    ->from('promotion_bindings as pb')
                    ->whereColumn('pb.promotion_id', 'promotions.id')
                    ->where(function ($inner) use ($product, $rcId) {
                        $inner->where('pb.product_id', $product->id)
                            ->orWhere('pb.building_id', $product->building_id);

                        if ($rcId !== null) {
                            $inner->orWhere('pb.residential_complex_id', $rcId);
                        }
                    });
            })
            ->orderByDesc('id')
            ->get();
    }
}
