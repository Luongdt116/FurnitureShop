<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserAddressRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $addressId = $this->route('address');
        if ($addressId !== null) {
            $nested = $this->input('addresses.'.(string) $addressId);
            if (is_array($nested)) {
                $this->merge($nested);
            }
        }
    }

    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^(03|05|07|08|09)[0-9]{8}$/'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
        ];
    }
}
