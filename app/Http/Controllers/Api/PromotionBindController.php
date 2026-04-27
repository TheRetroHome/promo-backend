<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promotion\BindPromotionRequest;
use App\Models\Promotion;
use App\Models\PromotionBinding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PromotionBindController extends Controller
{
    public function __invoke(BindPromotionRequest $request, Promotion $promotion): JsonResponse
    {
        $binding = PromotionBinding::create([
            'promotion_id' => $promotion->id,
            'product_id' => $request->input('product_id'),
            'building_id' => $request->input('building_id'),
            'residential_complex_id' => $request->input('residential_complex_id'),
        ]);

        return response()->json([
            'id' => $binding->id,
            'promotion_id' => $binding->promotion_id,
            'product_id' => $binding->product_id,
            'building_id' => $binding->building_id,
            'residential_complex_id' => $binding->residential_complex_id,
        ], Response::HTTP_CREATED);
    }
}
