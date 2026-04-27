<?php

use App\Http\Controllers\Api\ProductOfferController;
use App\Http\Controllers\Api\PromotionBindController;
use App\Http\Controllers\Api\PromotionCompatibilityController;
use App\Http\Controllers\Api\PromotionController;
use Illuminate\Support\Facades\Route;

Route::post('promotions', [PromotionController::class, 'store']);
Route::put('promotions/{promotion}', [PromotionController::class, 'update']);
Route::delete('promotions/{promotion}', [PromotionController::class, 'destroy']);

Route::post('promotions/{promotion}/bind', PromotionBindController::class);

Route::post(
    'promotions/{promotion}/compatible-with/{another}',
    [PromotionCompatibilityController::class, 'attach']
);
Route::delete(
    'promotions/{promotion}/compatible-with/{another}',
    [PromotionCompatibilityController::class, 'detach']
);

Route::get('products/{product}/offer', ProductOfferController::class);
