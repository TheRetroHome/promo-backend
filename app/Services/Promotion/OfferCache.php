<?php

namespace App\Services\Promotion;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * Кэш-обёртка вокруг OfferCalculator.
 *
 * Используется тегированный кэш Redis. Тег "offers" позволяет одной командой
 * сбрасывать все рассчитанные офферы при изменении любой акции / привязки /
 * правила совместимости. Тег "offer:product:{id}" — для точечного сброса
 * (когда мы точно знаем, какие товары затронуты).
 *
 * TTL небольшой (5 минут) — это страховка на случай, если акция должна
 * "сгореть" по времени, а evict-событие почему-то не дошло.
 */
class OfferCache
{
    public const TTL_SECONDS = 300;

    private const ROOT_TAG = 'offers';

    public function __construct(private readonly OfferCalculator $calculator)
    {
    }

    public function get(Product $product): array
    {
        $key = $this->keyFor($product->id);

        return Cache::tags([self::ROOT_TAG, $this->productTag($product->id)])
            ->remember($key, self::TTL_SECONDS, fn () => $this->calculator->calculate($product));
    }

    public function flushAll(): void
    {
        Cache::tags(self::ROOT_TAG)->flush();
    }

    public function flushProduct(int $productId): void
    {
        Cache::tags($this->productTag($productId))->flush();
    }

    private function keyFor(int $productId): string
    {
        return 'offer:product:'.$productId;
    }

    private function productTag(int $productId): string
    {
        return 'offer:product:'.$productId;
    }
}
