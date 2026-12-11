<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\CouponService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartCouponController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService
    ) {}

    public function apply(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);
        $items = $this->cartService->visibleItems(
            $request->user(),
            $request->session()->getId(),
            $request->session()->get('pending_guest_cart_session_id')
        );
        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Thêm sản phẩm vào giỏ trước khi áp dụng mã ưu đãi.',
            ]);
        }
        $subtotalMinorUnits = $items->sum(function ($item): int {
            if (! $item->product || ! $item->product->is_active) {
                return 0;
            }

            return Money::finalProductUnitPrice(
                (string) $item->product->getRawOriginal('price'),
                (int) $item->product->discount_percent
            ) * (int) $item->quantity;
        });
        $result = $this->couponService->validateAndCalculate(
            $validated['coupon_code'],
            Money::fromMinorUnits($subtotalMinorUnits)
        );

        $request->session()->put('applied_coupon', [
            'coupon_id' => $result['coupon_id'],
            'code' => $result['code'],
        ]);

        return back()->with('success', "Đã áp dụng mã {$result['code']}; giảm ".Money::formatVnd(Money::toMinorUnits($result['discount_amount'])).'₫.');
    }

    public function remove(Request $request): RedirectResponse
    {
        $request->session()->forget('applied_coupon');

        return back()->with('info', 'Đã gỡ bỏ mã ưu đãi khỏi giỏ hàng.');
    }
}
