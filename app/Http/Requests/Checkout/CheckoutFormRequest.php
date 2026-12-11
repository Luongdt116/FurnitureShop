<?php

namespace App\Http\Requests\Checkout;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CheckoutFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+().\s-]{8,20}$/'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:5000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $sessionKey = $this->session()->get('checkout.idempotency_key');
            $completedKeys = $this->session()->get('checkout.completed_idempotency_keys', []);
            $submittedKey = (string) $this->input('idempotency_key');
            $isCurrentKey = is_string($sessionKey) && hash_equals($sessionKey, $submittedKey);
            $isCompletedKey = is_array($completedKeys) && in_array($submittedKey, $completedKeys, true);

            if (! $isCurrentKey && ! $isCompletedKey) {
                $validator->errors()->add('idempotency_key', 'Phiên đặt hàng đã hết hạn. Vui lòng tải lại trang thanh toán.');
            }
        });
    }
}
