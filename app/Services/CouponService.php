<?php

namespace App\Services;

use App\Models\Coupon;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function normalizeCode(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * Validate coupon eligibility and compute discount against a server-side
     * order subtotal without mutating `used_count`.
     *
     * @return array{
     *     coupon: Coupon,
     *     coupon_id: int,
     *     code: string,
     *     discount_type: string,
     *     discount_value: float,
     *     discount_amount: float,
     *     final_subtotal: float
     * }
     */
    public function validateAndCalculate(string $code, float|int|string $subtotal, ?Carbon $at = null): array
    {
        $normalizedCode = $this->normalizeCode($code);
        if ($normalizedCode === '') {
            throw ValidationException::withMessages([
                'coupon_code' => 'Vui lòng nhập mã giảm giá.',
            ]);
        }

        $coupon = Coupon::query()->where('code', $normalizedCode)->first();

        return $this->assertEligibleAndCalculate($coupon, (float) $subtotal, $at ?? Carbon::now());
    }

    /**
     * Lock the coupon row inside an active database transaction, re-verify
     * eligibility & usage quota, increment `used_count`, and return the
     * computed discount payload for TV2 checkout placement.
     *
     * @return array{
     *     coupon: Coupon,
     *     coupon_id: int,
     *     code: string,
     *     discount_type: string,
     *     discount_value: float,
     *     discount_amount: float,
     *     final_subtotal: float
     * }
     */
    public function redeemInTransaction(string|int $couponCodeOrId, float|int|string $subtotal, ?Carbon $at = null): array
    {
        $query = Coupon::query()->lockForUpdate();

        if (is_int($couponCodeOrId)) {
            $coupon = $query->whereKey($couponCodeOrId)->first();
        } else {
            $normalizedCode = $this->normalizeCode($couponCodeOrId);
            $coupon = $normalizedCode !== '' ? $query->where('code', $normalizedCode)->first() : null;
        }

        $result = $this->assertEligibleAndCalculate($coupon, (float) $subtotal, $at ?? Carbon::now());

        /** @var Coupon $lockedCoupon */
        $lockedCoupon = $result['coupon'];
        $lockedCoupon->used_count = (int) $lockedCoupon->used_count + 1;
        $lockedCoupon->save();

        return $result;
    }

    /**
     * @return array{
     *     coupon: Coupon,
     *     coupon_id: int,
     *     code: string,
     *     discount_type: string,
     *     discount_value: float,
     *     discount_amount: float,
     *     final_subtotal: float
     * }
     */
    private function assertEligibleAndCalculate(?Coupon $coupon, float $subtotal, Carbon $now): array
    {
        $cleanSubtotal = max(0.0, round($subtotal, 2));

        if ($coupon === null || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Mã ưu đãi không hợp lệ hoặc đã ngừng áp dụng.',
            ]);
        }

        if ($coupon->starts_at !== null && $now->lt($coupon->starts_at)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Mã ưu đãi chưa đến thời gian có hiệu lực.',
            ]);
        }

        if ($coupon->ends_at !== null && $now->gt($coupon->ends_at)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Mã ưu đãi đã hết hạn sử dụng.',
            ]);
        }

        if ($coupon->usage_limit !== null && (int) $coupon->used_count >= (int) $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Mã ưu đãi đã hết lượt sử dụng.',
            ]);
        }

        $minOrderAmount = (float) $coupon->min_order_amount;
        if ($cleanSubtotal < $minOrderAmount) {
            throw ValidationException::withMessages([
                'coupon_code' => sprintf(
                    'Đơn hàng cần đạt tối thiểu %s₫ để áp dụng mã %s.',
                    number_format($minOrderAmount, 0, ',', '.'),
                    $coupon->code
                ),
            ]);
        }

        $discountValue = max(0.0, (float) $coupon->discount_value);
        if ($coupon->discount_type === 'percent') {
            $percent = min(100.0, $discountValue);
            $discountAmount = round($cleanSubtotal * ($percent / 100.0), 2);
        } else {
            $discountAmount = round($discountValue, 2);
        }

        if ($coupon->max_discount !== null) {
            $discountAmount = min($discountAmount, max(0.0, (float) $coupon->max_discount));
        }

        $discountAmount = min($cleanSubtotal, max(0.0, $discountAmount));

        return [
            'coupon' => $coupon,
            'coupon_id' => (int) $coupon->id,
            'code' => (string) $coupon->code,
            'discount_type' => (string) $coupon->discount_type,
            'discount_value' => $discountValue,
            'discount_amount' => $discountAmount,
            'final_subtotal' => max(0.0, round($cleanSubtotal - $discountAmount, 2)),
        ];
    }
}
