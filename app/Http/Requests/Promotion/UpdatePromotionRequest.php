<?php

namespace App\Http\Requests\Promotion;

use App\Enums\AdjustmentType;
use App\Enums\PromotionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', Rule::enum(PromotionType::class)],
            'adjustment_type' => ['sometimes', 'nullable', Rule::enum(AdjustmentType::class)],
            'adjustment_value' => ['sometimes', 'nullable', 'numeric'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
