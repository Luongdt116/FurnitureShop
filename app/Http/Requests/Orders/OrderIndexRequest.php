<?php

namespace App\Http\Requests\Orders;

use App\Support\OrderStatusDisplay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(array_merge(['all'], array_keys(OrderStatusDisplay::labels())))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
