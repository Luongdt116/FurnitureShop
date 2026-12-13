<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\Checkout\CheckoutFormRequest;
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

        $user = $request->user();
        $cartSummary = $this->cartService->checkoutSummary(
            $user,
            $request->session()->getId(),
            $request->session()->get('pending_guest_cart_session_id')
        );
        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get(['id', 'recipient_name', 'phone', 'province', 'district', 'ward', 'address_line', 'is_default']);
        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $paymentMethods = array_map(static fn (PaymentMethod $method): array => [
            'value' => $method->value,
            'label' => $method->label(),
            'description' => match ($method) {
                PaymentMethod::Cod => 'Thanh toán sau khi nhận và kiểm tra sản phẩm.',
                PaymentMethod::OnlineDemo => 'Sau khi đặt đơn, bạn có 30 phút để thanh toán. Hạn cụ thể sẽ hiển thị trong mục Đơn hàng.',
                default => '',
            },
            'suffix' => $method === PaymentMethod::Cod ? '(COD)' : '',
        ], PaymentMethod::checkoutOptions());
        $summaryItems = $cartSummary['items']->map(fn (array $item): array => [
            ...$item,
            'unit_price_display' => Money::formatVnd($item['unit_price_minor_units']),
            'line_total_display' => Money::formatVnd($item['line_total_minor_units']),
        ]);
        $idempotencyKey = $request->session()->get('checkout.idempotency_key');
        if (! is_string($idempotencyKey)) {
            $idempotencyKey = (string) Str::uuid();
            $request->session()->put('checkout.idempotency_key', $idempotencyKey);
        }

        return view('storefront.checkout', [
            'summaryItems' => $summaryItems,
            'subtotal' => $cartSummary['subtotal'],
            'subtotalDisplay' => Money::formatVnd($cartSummary['subtotal_minor_units']),
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'customerName' => $user->name,
            'customerPhone' => $user->phone,
            'paymentMethods' => $paymentMethods,
            'idempotencyKey' => $idempotencyKey,
        ]);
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
        $request->session()->forget('checkout.idempotency_key');

        $message = "Đặt hàng thành công. Mã đơn: {$order->order_code}";
        if ($order->payment_method !== 'cod' && $order->payment_expires_at) {
            $deadline = $order->payment_expires_at->copy()
                ->timezone(config('app.display_timezone', 'Asia/Ho_Chi_Minh'))
                ->format('H:i, d/m/Y');
            $message .= " Vui lòng thanh toán trong 30 phút, trước {$deadline}.";
        }

        return redirect()->route('orders.show', $order)->with('success', $message);
    }
}
