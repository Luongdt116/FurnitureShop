<?php

namespace App\Services;

use App\Mail\OrderConfirmationMail;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderPlacementService
{
    public function __construct(
        private readonly CouponService $couponService,
        private readonly StockService $stockService
    ) {}

    public function place(
        User $user,
        array $shipping,
        string $idempotencyKey,
        string $sessionId,
        ?string $pendingGuestSessionId = null,
        ?string $couponCode = null
    ): Order {
        try {
            [$order, $created] = DB::transaction(function () use (
                $user,
                $shipping,
                $idempotencyKey,
                $sessionId,
                $pendingGuestSessionId,
                $couponCode
            ): array {
                $existingOrder = Order::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existingOrder) {
                    return [$this->assertOrderOwnerAndLoad($existingOrder, $user), false];
                }

                $cartQuery = $this->cartQuery($user, $sessionId, $pendingGuestSessionId);
                $initialRows = (clone $cartQuery)->get(['id', 'product_id', 'quantity']);
                if ($initialRows->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
                }

                // Keep the shared checkout lock order: coupon, products by ID,
                // then cart rows. Never lock a not-yet-created order/payment.
                $lockedCoupon = $this->couponService->lockForCheckout($couponCode);
                $productIds = $initialRows->pluck('product_id')->unique()->sort()->values();
                $products = Product::withTrashed()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                $products->load('primaryImage');

                $cartRows = (clone $cartQuery)
                    ->orderBy('product_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                // A parallel request with the same key may have completed
                // while this one waited on product locks and removed the cart.
                if ($cartRows->isEmpty()) {
                    return [null, false];
                }

                $lockedProductIds = $cartRows->pluck('product_id')->unique()->sort()->values();
                if ($lockedProductIds->all() !== $productIds->all()) {
                    throw ValidationException::withMessages([
                        'cart' => 'Giỏ hàng vừa thay đổi. Vui lòng kiểm tra lại rồi đặt hàng.',
                    ]);
                }

                $quantities = $cartRows->groupBy('product_id')
                    ->map(fn (Collection $rows): int => (int) $rows->sum('quantity'));

                foreach ($productIds as $productId) {
                    $product = $products->get($productId);
                    $quantity = $quantities->get($productId, 0);

                    if (! $product || $product->trashed() || ! $product->is_active) {
                        throw ValidationException::withMessages([
                            'cart' => ($product?->name ?? 'Một sản phẩm trong giỏ').' đã ngừng kinh doanh. Vui lòng xóa sản phẩm đó.',
                        ]);
                    }

                    if ((int) $product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'cart' => "{$product->name} không đủ hàng: cần {$quantity}, hiện còn {$product->stock}.",
                        ]);
                    }
                }

                $subtotalMinorUnits = 0;
                $itemSnapshots = [];
                foreach ($productIds as $productId) {
                    $product = $products->get($productId);
                    $quantity = $quantities->get($productId);
                    $unitPriceMinorUnits = Money::finalProductUnitPrice(
                        (string) $product->getRawOriginal('price'),
                        (int) $product->discount_percent
                    );
                    $lineTotalMinorUnits = $unitPriceMinorUnits * $quantity;
                    $subtotalMinorUnits += $lineTotalMinorUnits;

                    $itemSnapshots[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_image' => $product->primaryImage?->path ?? $product->image,
                        'sku' => $product->sku,
                        'quantity' => $quantity,
                        'unit_price' => Money::fromMinorUnits($unitPriceMinorUnits),
                        'line_total' => Money::fromMinorUnits($lineTotalMinorUnits),
                    ];
                }
                $subtotal = Money::fromMinorUnits($subtotalMinorUnits);

                $address = implode(', ', array_filter([
                    trim($shipping['address_line']),
                    trim($shipping['ward']),
                    trim($shipping['district']),
                    trim($shipping['province']),
                ]));
                if (mb_strlen($address) > 500) {
                    throw ValidationException::withMessages([
                        'address_line' => 'Địa chỉ giao hàng quá dài. Vui lòng rút gọn địa chỉ.',
                    ]);
                }

                $coupon = $lockedCoupon
                    ? $this->couponService->redeemInTransaction($lockedCoupon, $subtotal)
                    : null;
                $discountAmount = $coupon['discount_amount'] ?? '0.00';
                $shippingFee = '0.00';
                $totalMinorUnits = $subtotalMinorUnits
                    + Money::toMinorUnits($shippingFee)
                    - Money::toMinorUnits($discountAmount);
                $order = Order::query()->create([
                    'order_code' => 'AL-'.now()->format('ymdHis').'-'.Str::upper(Str::random(5)),
                    'idempotency_key' => $idempotencyKey,
                    'user_id' => $user->id,
                    'coupon_id' => $coupon['coupon_id'] ?? null,
                    'recipient_name' => $shipping['recipient_name'],
                    'phone' => $shipping['phone'],
                    'address' => $address,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'discount_amount' => $discountAmount,
                    'total' => Money::fromMinorUnits($totalMinorUnits),
                    'status' => 'preparing',
                    'payment_method' => $shipping['payment_method'],
                    'payment_status' => 'pending',
                    'payment_expires_at' => null,
                    'customer_note' => $shipping['note'] ?? null,
                ]);

                $paymentExpiresAt = $shipping['payment_method'] === 'cod'
                    ? null
                    : $order->created_at->copy()->addMinutes(30);
                if ($paymentExpiresAt !== null) {
                    $order->payment_expires_at = $paymentExpiresAt;
                    $order->save();
                }

                $now = now();
                $orderItems = array_map(fn (array $item): array => [
                    'order_id' => $order->id,
                    ...$item,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $itemSnapshots);
                OrderItem::query()->insert($orderItems);

                $this->stockService->deductForOrder($order, $user);

                Payment::query()->create([
                    'order_id' => $order->id,
                    'method' => $shipping['payment_method'],
                    'provider' => $shipping['payment_method'] === 'cod' ? 'cash_on_delivery' : 'demo',
                    'status' => 'pending',
                    'amount' => $order->total,
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => 'preparing',
                    'changed_by' => $user->id,
                    'actor_type' => $user->isAdmin() ? 'admin' : 'customer',
                    'reason' => 'Khách hàng đặt hàng',
                ]);

                $cartRows->each->delete();

                return [$order->load('items', 'payments', 'user'), true];
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $order = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->where('user_id', $user->id)
                ->first();

            if (! $order) {
                throw $exception;
            }

            $order = $order->load('items', 'payments', 'user');
            $created = false;
        }

        if (! $order) {
            $order = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->where('user_id', $user->id)
                ->first();

            if (! $order) {
                throw ValidationException::withMessages([
                    'cart' => 'Giỏ hàng vừa được đặt ở một yêu cầu khác. Hãy tải lại trang đơn hàng.',
                ]);
            }

            $order = $order->load('items', 'payments', 'user');
            $created = false;
        }

        if ($created) {
            $this->queueConfirmationMail($order);
        }

        return $order;
    }

    private function assertOrderOwnerAndLoad(Order $order, User $user): Order
    {
        if ($order->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'checkout' => 'Mã xác nhận đơn hàng không hợp lệ. Vui lòng tải lại trang thanh toán.',
            ]);
        }

        return $order->load('items', 'payments', 'user');
    }

    private function queueConfirmationMail(Order $order): void
    {
        try {
            Mail::to($order->user->email)
                ->queue((new OrderConfirmationMail($order))->afterCommit());
        } catch (Throwable $exception) {
            Log::error('Could not queue order confirmation email.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);
        }
    }

    private function cartQuery(User $user, string $sessionId, ?string $pendingGuestSessionId): Builder
    {
        return Cart::query()->where(function (Builder $query) use ($user, $sessionId, $pendingGuestSessionId): void {
            $query->where('user_id', $user->id);
            $query->orWhere('session_id', $sessionId);
            if ($pendingGuestSessionId) {
                $query->orWhere('session_id', $pendingGuestSessionId);
            }
        });
    }
}
