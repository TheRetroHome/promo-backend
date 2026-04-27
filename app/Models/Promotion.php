<?php

namespace App\Models;

use App\Enums\AdjustmentType;
use App\Enums\PromotionType;
use App\Observers\PromotionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[ObservedBy(PromotionObserver::class)]
class Promotion extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'adjustment_type',
        'adjustment_value',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromotionType::class,
            'adjustment_type' => AdjustmentType::class,
            'adjustment_value' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function bindings(): HasMany
    {
        return $this->hasMany(PromotionBinding::class);
    }

    /**
     * Симметричная связь — выбираем все парные записи в обе стороны
     * и склеиваем результат во view-слое (см. compatibleIds()).
     */
    public function compatibilitiesAsA(): HasMany
    {
        return $this->hasMany(PromotionCompatibility::class, 'promotion_a_id');
    }

    public function compatibilitiesAsB(): HasMany
    {
        return $this->hasMany(PromotionCompatibility::class, 'promotion_b_id');
    }

    /**
     * Возвращает id всех акций, совместимых с данной.
     */
    public function compatibleIds(): array
    {
        $a = $this->compatibilitiesAsA()->pluck('promotion_b_id')->all();
        $b = $this->compatibilitiesAsB()->pluck('promotion_a_id')->all();

        return array_values(array_unique(array_merge($a, $b)));
    }

    public function scopeActiveOn(Builder $query, Carbon $moment): Builder
    {
        return $query->where('is_active', true)
            ->where('starts_at', '<=', $moment)
            ->where('ends_at', '>=', $moment);
    }
}
