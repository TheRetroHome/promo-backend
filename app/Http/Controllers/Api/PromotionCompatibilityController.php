<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Services\Promotion\CompatibilityRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PromotionCompatibilityController extends Controller
{
    public function __construct(private readonly CompatibilityRepository $repo)
    {
    }

    public function attach(Promotion $promotion, Promotion $another): JsonResponse
    {
        if ($promotion->id === $another->id) {
            return response()->json([
                'message' => 'Акция не может быть совместима сама с собой.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->repo->setPair($promotion->id, $another->id);

        return response()->json([
            'promotion_id' => $promotion->id,
            'compatible_with' => $another->id,
        ], Response::HTTP_CREATED);
    }

    public function detach(Promotion $promotion, Promotion $another): Response
    {
        $this->repo->removePair($promotion->id, $another->id);

        return response()->noContent();
    }
}
