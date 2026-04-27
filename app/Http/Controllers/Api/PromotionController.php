<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promotion\StorePromotionRequest;
use App\Http\Requests\Promotion\UpdatePromotionRequest;
use App\Http\Resources\PromotionResource;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PromotionController extends Controller
{
    public function store(StorePromotionRequest $request): JsonResponse
    {
        $promotion = Promotion::create($request->validated());

        return PromotionResource::make($promotion)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdatePromotionRequest $request, Promotion $promotion): PromotionResource
    {
        $promotion->fill($request->validated())->save();

        return PromotionResource::make($promotion->fresh());
    }

    public function destroy(Promotion $promotion): Response
    {
        $promotion->delete();

        return response()->noContent();
    }
}
