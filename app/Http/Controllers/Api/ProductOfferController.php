<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Promotion\OfferCache;
use Illuminate\Http\JsonResponse;

class ProductOfferController extends Controller
{
    public function __construct(private readonly OfferCache $cache)
    {
    }

    public function __invoke(Product $product): JsonResponse
    {
        return response()->json($this->cache->get($product));
    }
}
