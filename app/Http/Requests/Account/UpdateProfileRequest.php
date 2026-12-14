<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    public function rules(): array
    {
        $user = $this->user();
        $emailChanged = $user !== null
            && mb_strtolower(trim((string) $this->input('email'))) !== mb_strtolower($user->email);

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'regex:/^(03|05|07|08|09)[0-9]{8}$/'],
            'current_password' => [Rule::requiredIf($emailChanged), 'nullable', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại để đổi email.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
        ];
    }
}
