<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'password.letters' => 'Mật khẩu mới phải có ít nhất một chữ cái.',
            'password.numbers' => 'Mật khẩu mới phải có ít nhất một chữ số.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ];
    }
}
