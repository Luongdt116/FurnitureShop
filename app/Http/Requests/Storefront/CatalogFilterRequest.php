<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:180'],
            'room' => ['nullable', 'string', 'max:100'],
            'material' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:500000000'],
            'max_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:500000000',
                Rule::when($this->filled('min_price'), ['gte:min_price']),
            ],
            'q' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'string', 'max:30'],
            'per_page' => ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_price.gte' => 'Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.',
            'q.max' => 'Từ khóa tìm kiếm không được vượt quá 120 ký tự.',
        ];
    }
}
