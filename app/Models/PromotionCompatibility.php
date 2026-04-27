<?php

namespace App\Models;

use App\Observers\PromotionCompatibilityObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(PromotionCompatibilityObserver::class)]
class PromotionCompatibility extends Model
{
    use HasFactory;

    protected $fillable = ['promotion_a_id', 'promotion_b_id'];

    public function promotionA(): BelongsTo
    {
        return $this->belongsTo(Promotion::class, 'promotion_a_id');
    }

    public function promotionB(): BelongsTo
    {
        return $this->belongsTo(Promotion::class, 'promotion_b_id');
    }
}
