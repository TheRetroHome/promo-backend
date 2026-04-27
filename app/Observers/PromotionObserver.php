<?php

namespace App\Observers;

use App\Models\Promotion;
use App\Services\Promotion\OfferCache;

class PromotionObserver
{
    public function __construct(private readonly OfferCache $cache)
    {
    }

    public function saved(Promotion $promotion): void
    {
        $this->cache->flushAll();
    }

    public function deleted(Promotion $promotion): void
    {
        $this->cache->flushAll();
    }

    public function restored(Promotion $promotion): void
    {
        $this->cache->flushAll();
    }

    public function forceDeleted(Promotion $promotion): void
    {
        $this->cache->flushAll();
    }
}
