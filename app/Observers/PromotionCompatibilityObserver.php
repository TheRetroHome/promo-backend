<?php

namespace App\Observers;

use App\Models\PromotionCompatibility;
use App\Services\Promotion\OfferCache;

class PromotionCompatibilityObserver
{
    public function __construct(private readonly OfferCache $cache)
    {
    }

    public function saved(PromotionCompatibility $row): void
    {
        $this->cache->flushAll();
    }

    public function deleted(PromotionCompatibility $row): void
    {
        $this->cache->flushAll();
    }
}
