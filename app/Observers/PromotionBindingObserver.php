<?php

namespace App\Observers;

use App\Models\PromotionBinding;
use App\Services\Promotion\OfferCache;

class PromotionBindingObserver
{
    public function __construct(private readonly OfferCache $cache)
    {
    }

    public function saved(PromotionBinding $binding): void
    {
        // Изменение биндинга затрагивает разный по объёму набор товаров,
        // и считать его дешевле флашем всего тега.
        $this->cache->flushAll();
    }

    public function deleted(PromotionBinding $binding): void
    {
        $this->cache->flushAll();
    }
}
