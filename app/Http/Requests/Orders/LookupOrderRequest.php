<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class LookupOrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'order_code' => is_string($this->input('order_code')) ? strtoupper(trim($this->input('order_code'))) : $this->input('order_code'),
            'contact' => is_string($this->input('contact')) ? trim($this->input('contact')) : $this->input('contact'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_code' => ['required', 'string', 'max:30'],
            'contact' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_code.required' => 'Vui lòng nhập mã đơn hàng.',
            'contact.required' => 'Vui lòng nhập số điện thoại hoặc email đã dùng khi đặt hàng.',
        ];
    }
}
