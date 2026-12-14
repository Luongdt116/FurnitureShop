<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;

use App\Http\Requests\Orders\CancelOrderRequest;
use App\Http\Requests\Orders\OrderIndexRequest;
use App\Models\Order;
use App\Services\CancellationService;
use App\Support\Money;

use App\Support\OrderStatusDisplay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request): View
    {
        Gate::authorize('viewAny', Order::class);
        $filters = $request->validated();
        $statusLabels = ['all' => 'Tất cả'] + OrderStatusDisplay::labels();
        $status = $filters['status'] ?? 'all';

        $orders = $request->user()
            ->orders()
            ->with(['items' => fn ($query) => $query->select([
                'id',
                'order_id',
                'product_name',
                'product_image',
                'sku',
                'quantity',
                'unit_price',
                'line_total',
            ]), 'latestPayment:id,order_id,method,status,amount,paid_at'])
            ->withCount('items')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $orders->getCollection()->each(function (Order $order): void {
            $paymentMethod = PaymentMethod::tryFrom((string) $order->payment_method);
            $paymentStatusValue = (string) ($order->latestPayment?->status ?? $order->payment_status);
            $paymentStatus = PaymentStatus::tryFrom($paymentStatusValue);

            $order->setAttribute('payment_method_label', $paymentMethod?->label() ?? $order->payment_method);
            $order->setAttribute('payment_status_label', $paymentStatus?->label() ?? $paymentStatusValue);
            $order->setAttribute('total_display', Money::formatVnd(Money::toMinorUnits((string) $order->total)));
            $order->items->each(function ($item): void {
                $item->setAttribute('unit_price_display', Money::formatVnd(Money::toMinorUnits((string) $item->unit_price)));
                $item->setAttribute('line_total_display', Money::formatVnd(Money::toMinorUnits((string) $item->line_total)));
            });
        });

        return view('storefront.orders.index', compact('orders', 'status', 'statusLabels'));
    }

    public function show(Request $request, Order $order): View
    {
        $order = $request->user()
            ->orders()
            ->with([
                'items:id,order_id,product_id,product_name,product_image,sku,quantity,unit_price,line_total',
                'items.review',
                'latestPayment:id,order_id,method,status,amount,transaction_code,paid_at,refunded_at',
                'statusHistories' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
                'statusHistories.changedBy:id,name',
            ])
            ->whereKey($order->getKey())
            ->firstOrFail();
        Gate::authorize('view', $order);

        $statusLabels = OrderStatusDisplay::labels();
        $paymentMethod = PaymentMethod::tryFrom((string) $order->payment_method);
        $paymentMethodLabel = $paymentMethod?->label() ?? $order->payment_method;
        $paymentStatusValue = (string) ($order->latestPayment?->status ?? $order->payment_status);
        $paymentStatus = PaymentStatus::tryFrom($paymentStatusValue);
        $paymentStatusLabel = $paymentStatus?->label() ?? $paymentStatusValue;
        $onlinePayment = $paymentMethod?->isOnline() ?? false;
        $paymentExpiresAt = $order->payment_expires_at;
        $paymentExpiresAtDisplay = $paymentExpiresAt?->copy()
            ->timezone(config('app.display_timezone', 'Asia/Ho_Chi_Minh'));
        $paymentExpiresAtUtc = $paymentExpiresAt?->copy()->utc()->toIso8601String();
        $showPaymentCountdown = $onlinePayment
            && $paymentStatus === PaymentStatus::Pending
            && $order->status !== 'cancelled'
            && $paymentExpiresAt !== null;
        $canCancel = in_array($order->status, ['preparing', 'awaiting_shipment'], true);
        $canPay = $onlinePayment
            && in_array($paymentStatus, [PaymentStatus::Pending, PaymentStatus::Failed], true)
            && in_array($order->status, ['preparing', 'awaiting_shipment'], true)
            && $paymentExpiresAt?->isFuture() === true;
        $canReturn = $order->status === 'delivered';
        $canReview = $canReturn;
        $alreadyRequested = DB::table('return_request_items')
            ->join('return_requests', 'return_requests.id', '=', 'return_request_items.return_request_id')
            ->where('return_requests.order_id', $order->id)
            ->whereNotIn('return_requests.status', ['rejected', 'cancelled'])
            ->select('return_request_items.order_item_id')
            ->selectRaw('SUM(return_request_items.quantity) as requested_quantity')
            ->groupBy('return_request_items.order_item_id')
            ->pluck('requested_quantity', 'order_item_id');
        $returnableQuantities = $order->items->mapWithKeys(fn ($item) => [
            $item->id => max(0, $item->quantity - (int) ($alreadyRequested[$item->id] ?? 0)),
        ]);
        foreach (['subtotal', 'shipping_fee', 'discount_amount', 'total'] as $amountField) {
            $order->setAttribute(
                $amountField.'_display',
                Money::formatVnd(Money::toMinorUnits((string) $order->{$amountField}))
            );
        }
        $order->items->each(function ($item): void {
            $item->setAttribute('unit_price_display', Money::formatVnd(Money::toMinorUnits((string) $item->unit_price)));
            $item->setAttribute('line_total_display', Money::formatVnd(Money::toMinorUnits((string) $item->line_total)));
        });

        return view('storefront.orders.show', compact(
            'order',
            'statusLabels',
            'paymentMethodLabel',
            'paymentStatusValue',
            'paymentStatusLabel',
            'onlinePayment',
            'paymentExpiresAt',
            'paymentExpiresAtDisplay',
            'paymentExpiresAtUtc',
            'showPaymentCountdown',
            'canCancel',
            'canPay',
            'canReturn',
            'canReview',
            'returnableQuantities'
        ));
    }

    public function cancel(CancelOrderRequest $request, Order $order, CancellationService $cancellations): RedirectResponse
    {
        $ownedOrder = $request->user()
            ->orders()
            ->whereKey($order->getKey())
            ->firstOrFail();
        Gate::authorize('cancel', $ownedOrder);

        if ($ownedOrder->status === 'cancelled') {
            return redirect()->route('orders.show', $ownedOrder)
                ->with('error', 'Đơn hàng này đã được hủy trước đó.');
        }

        $cancelled = $cancellations->cancelByCustomer(
            $ownedOrder->id,
            $request->user(),
            $request->validated('reason')
        );

        if (! $cancelled) {
            return redirect()->route('orders.show', $ownedOrder)
                ->with('error', 'Đơn hàng đã thay đổi trạng thái và hiện không thể hủy.');
        }

        return redirect()
            ->route('orders.show', $ownedOrder)
            ->with('success', 'Yêu cầu hủy đơn hàng đã được xử lý.');
    }
}
