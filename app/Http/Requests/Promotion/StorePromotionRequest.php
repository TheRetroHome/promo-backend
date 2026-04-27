<?php

namespace App\Http\Requests\Promotion;

use App\Enums\AdjustmentType;
use App\Enums\PromotionType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(PromotionType::class)],
            'adjustment_type' => ['nullable', Rule::enum(AdjustmentType::class)],
            'adjustment_value' => ['nullable', 'numeric'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->input('type') !== PromotionType::Price->value) {
                return;
            }

            if ($this->input('adjustment_type') === null) {
                $v->errors()->add('adjustment_type', 'Для ценовой акции тип корректировки обязателен.');
            }

            if ($this->input('adjustment_value') === null) {
                $v->errors()->add('adjustment_value', 'Для ценовой акции значение корректировки обязательно.');
            }

            if ($this->input('adjustment_type') === AdjustmentType::Percent->value) {
                $value = (float) $this->input('adjustment_value');
                if ($value < -100) {
                    $v->errors()->add('adjustment_value', 'Процент не может быть меньше -100.');
                }
            }
        });
    }
}
