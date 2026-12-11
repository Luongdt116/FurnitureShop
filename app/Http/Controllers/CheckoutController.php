<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout\CheckoutFormRequest;
use App\Models\Cart;
use App\Services\CartService;
use App\Services\OrderPlacementService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderPlacementService $orderPlacementService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->is_active, 403);

        $cartItems = $this->cartService->visibleItems(
            $request->user(),
            $request->session()->getId(),
            $request->session()->get('pending_guest_cart_session_id')
        );
        $subtotalMinorUnits = $cartItems->sum(function (Cart $item): int {
            if (! $item->product || ! $item->product->is_active) {
                return 0;
            }

            return Money::finalProductUnitPrice(
                (string) $item->product->getRawOriginal('price'),
                (int) $item->product->discount_percent
            ) * (int) $item->quantity;
        });
        $subtotal = Money::fromMinorUnits($subtotalMinorUnits);
        $idempotencyKey = $request->session()->get('checkout.idempotency_key');
        if (! is_string($idempotencyKey)) {
            $idempotencyKey = (string) Str::uuid();
            $request->session()->put('checkout.idempotency_key', $idempotencyKey);
        }

        return view('storefront.checkout', compact('cartItems', 'subtotal', 'idempotencyKey'));
    }

    public function store(CheckoutFormRequest $request): RedirectResponse
    {
        $shipping = $request->validated();

        $order = $this->orderPlacementService->place(
            $request->user(),
            $shipping,
            ($shipping['idempotency_key'] ?? null) ?: (string) Str::uuid(),
            $request->session()->getId(),
            $request->session()->get('pending_guest_cart_session_id'),
            $request->session()->get('applied_coupon.code')
        );

        $request->session()->forget('pending_guest_cart_session_id');
        $request->session()->forget('cart');
        $request->session()->forget('applied_coupon');
        $completedKeys = $request->session()->get('checkout.completed_idempotency_keys', []);
        $completedKeys[] = $shipping['idempotency_key'];
        $request->session()->put('checkout.completed_idempotency_keys', array_slice(array_values(array_unique($completedKeys)), -5));
        if ($request->session()->get('checkout.idempotency_key') === $shipping['idempotency_key']) {
            $request->session()->forget('checkout.idempotency_key');
        }

        $message = "Đặt hàng thành công. Mã đơn: {$order->order_code}";
        if ($order->payment_method !== 'cod' && $order->payment_expires_at) {
            $deadline = $order->payment_expires_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('H:i, d/m/Y');
            $message .= " Vui lòng thanh toán trong 30 phút, trước {$deadline}.";
        }

        return redirect()->route('orders.show', $order)->with('success', $message);
    }
}
