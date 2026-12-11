<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && (bool) $user->is_active;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => mb_strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Coupon|int|string|null $routeVoucher */
        $routeVoucher = $this->route('voucher');
        $ignoreId = $routeVoucher instanceof Coupon ? $routeVoucher->getKey() : $routeVoucher;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($ignoreId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => [
                'required',
                'numeric',
                'min:0.01',
                'max:9999999999.99',
                Rule::when($this->input('discount_type') === 'percent', ['max:100']),
            ],
            'max_discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => [
                'nullable',
                'date',
                Rule::when($this->filled('starts_at'), ['after_or_equal:starts_at']),
            ],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Mã giảm giá là bắt buộc.',
            'code.regex' => 'Mã giảm giá chỉ gồm chữ cái không dấu, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'code.unique' => 'Mã giảm giá này đã tồn tại trong hệ thống.',
            'discount_value.max' => 'Giá trị giảm theo phần trăm không được vượt quá 100%.',
            'ends_at.after_or_equal' => 'Thời điểm kết thúc phải lớn hơn hoặc bằng thời điểm bắt đầu.',
        ];
    }
}
