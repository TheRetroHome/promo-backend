<?php

namespace App\Http\Requests\Promotion;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class BindPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'residential_complex_id' => ['nullable', 'integer', 'exists:residential_complexes,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $present = array_filter([
                $this->input('product_id'),
                $this->input('building_id'),
                $this->input('residential_complex_id'),
            ], fn ($x) => $x !== null);

            if (count($present) !== 1) {
                $v->errors()->add(
                    'binding',
                    'Нужно указать ровно один из идентификаторов: product_id, building_id или residential_complex_id.'
                );
            }
        });
    }
}
