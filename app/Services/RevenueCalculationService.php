<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class RevenueCalculationService
{
    private const PAYMENT_METHODS = [
        'cod' => 'Thanh toán COD khi nhận hàng',
        'vietqr' => 'Chuyển khoản ngân hàng VietQR',
        'vnpay' => 'Cổng thanh toán điện tử VNPAY',
        'online_demo' => 'Cổng thẻ quốc tế (Demo)',
    ];

    private const ELIGIBLE_ORDER_SQL = "(orders.status = 'delivered' AND (orders.payment_status = 'paid' OR EXISTS (SELECT 1 FROM payments WHERE payments.order_id = orders.id AND payments.status IN ('paid', 'completed'))))";

    /**
     * Aggregate accounting KPIs directly in MySQL without loading order
     * collections into PHP memory and without row-multiplying joins.
     *
     * @return array<string, float|int>
     */
    public function getSummaryMetrics(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $row = $this->baseAggregatedOrdersQuery($startDate, $endDate)
            ->selectRaw('
                COUNT(*) as total_orders_count,
                SUM(CASE WHEN orders.status = \'cancelled\' THEN 1 ELSE 0 END) as cancelled_orders_count,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' THEN 1 ELSE 0 END) as delivered_orders_count,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' THEN GREATEST(0, orders.total) ELSE 0 END) as gross_revenue,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' THEN LEAST(GREATEST(0, orders.total), GREATEST(0, COALESCE(ret_agg.completed_refund_sum, 0))) ELSE 0 END) as total_refunds,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' THEN COALESCE(orders.discount_amount, 0) ELSE 0 END) as voucher_discount_total,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' AND COALESCE(ret_agg.has_completed_refund, 0) = 1 THEN 1 ELSE 0 END) as refunded_orders_count,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' AND COALESCE(ret_agg.has_completed_exchange, 0) = 1 THEN 1 ELSE 0 END) as exchange_orders_count,
                SUM(CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' AND (COALESCE(ret_agg.has_completed_refund, 0) = 1 OR COALESCE(ret_agg.has_completed_exchange, 0) = 1) THEN 1 ELSE 0 END) as orders_with_returns
            ')
            ->first();

        $grossRevenue = (float) ($row->gross_revenue ?? 0);
        $totalRefunds = (float) ($row->total_refunds ?? 0);
        $netRevenue = max(0.0, $grossRevenue - $totalRefunds);
        $voucherDiscountTotal = (float) ($row->voucher_discount_total ?? 0);
        $totalOrdersCount = (int) ($row->total_orders_count ?? 0);
        $deliveredCount = (int) ($row->delivered_orders_count ?? 0);
        $cancelledCount = (int) ($row->cancelled_orders_count ?? 0);
        $refundedOrdersCount = (int) ($row->refunded_orders_count ?? 0);
        $exchangeOrdersCount = (int) ($row->exchange_orders_count ?? 0);
        $ordersWithReturns = (int) ($row->orders_with_returns ?? 0);

        return [
            'gross_revenue' => $grossRevenue,
            'total_refunds' => $totalRefunds,
            'net_revenue' => $netRevenue,
            'voucher_discount_total' => $voucherDiscountTotal,
            'total_orders_count' => $totalOrdersCount,
            'delivered_orders_count' => $deliveredCount,
            'cancelled_orders_count' => $cancelledCount,
            'refunded_orders_count' => $refundedOrdersCount,
            'exchange_orders_count' => $exchangeOrdersCount,
            'aov' => $deliveredCount > 0 ? round($netRevenue / $deliveredCount) : 0,
            'return_rate' => $totalOrdersCount > 0 ? round(($ordersWithReturns / $totalOrdersCount) * 100, 2) : 0.0,
            'cancellation_rate' => $totalOrdersCount > 0 ? round(($cancelledCount / $totalOrdersCount) * 100, 2) : 0.0,
        ];
    }

    /**
     * Group recent monthly accounting trend in MySQL using `CONVERT_TZ` from
     * the database storage timezone to `Asia/Ho_Chi_Minh` (`+07:00`).
     *
     * @return list<array<string, float|int|string>>
     */
    public function getMonthlyRevenueTrend(int $months = 6): array
    {
        $displayTz = $this->displayTimezone();
        $storageOffset = $this->storageTimezoneOffset();
        $displayOffset = $this->displayTimezoneOffset();
        $monthCount = max(1, $months);

        $nowDisplay = Carbon::now($displayTz);
        $firstMonthStart = $nowDisplay->copy()->subMonthsNoOverflow($monthCount - 1)->startOfMonth();
        $lastMonthEnd = $nowDisplay->copy()->endOfMonth();

        $monthExpr = sprintf(
            "DATE_FORMAT(CONVERT_TZ(orders.created_at, '%s', '%s'), '%%Y-%%m')",
            $storageOffset,
            $displayOffset
        );

        $monthlyRows = $this->baseAggregatedOrdersQuery($firstMonthStart, $lastMonthEnd)
            ->whereRaw(self::ELIGIBLE_ORDER_SQL)
            ->selectRaw(
                $monthExpr.' as month_key,
                COUNT(*) as delivered_orders_count,
                SUM(GREATEST(0, orders.total)) as gross_revenue,
                SUM(LEAST(GREATEST(0, orders.total), GREATEST(0, COALESCE(ret_agg.completed_refund_sum, 0)))) as total_refunds'
            )
            ->groupByRaw($monthExpr)
            ->get()
            ->keyBy('month_key');

        $trend = [];
        for ($i = $monthCount - 1; $i >= 0; $i--) {
            $targetMonth = $nowDisplay->copy()->subMonthsNoOverflow($i);
            $monthKey = $targetMonth->format('Y-m');
            $agg = $monthlyRows->get($monthKey);

            $gross = (float) ($agg->gross_revenue ?? 0);
            $refunds = (float) ($agg->total_refunds ?? 0);
            $net = max(0.0, $gross - $refunds);

            $trend[] = [
                'month_key' => $monthKey,
                'label' => 'T'.$targetMonth->format('m'),
                'full_label' => 'Tháng '.$targetMonth->format('m/Y'),
                'gross_revenue' => $gross,
                'refunds' => $refunds,
                'net_revenue' => $net,
                'orders_count' => (int) ($agg->delivered_orders_count ?? 0),
            ];
        }

        return $trend;
    }

    /**
     * Allocate each eligible order's net revenue proportionally across product
     * categories using isolated pre-grouped subqueries (zero row duplication).
     */
    public function getCategoryBreakdown(?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        $categories = Category::query()->select(['id', 'name', 'slug'])->get();
        $results = $categories->map(static fn (Category $category): object => (object) [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'revenue' => 0.0,
            'quantity' => 0,
            'percentage' => 0.0,
        ])->keyBy('id');

        if ($results->isEmpty()) {
            return collect();
        }

        $orderCategorySub = DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->selectRaw('
                order_items.order_id,
                products.category_id,
                SUM(order_items.line_total) as category_line_total,
                SUM(order_items.quantity) as category_quantity
            ')
            ->groupBy('order_items.order_id', 'products.category_id');

        $orderGrossLinesSub = DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNull('products.deleted_at')
            ->selectRaw('order_items.order_id, SUM(order_items.line_total) as order_line_gross')
            ->groupBy('order_items.order_id');

        $allocatedRows = $this->baseAggregatedOrdersQuery($startDate, $endDate)
            ->joinSub($orderCategorySub, 'cat_lines', 'cat_lines.order_id', '=', 'orders.id')
            ->joinSub($orderGrossLinesSub, 'ord_lines', 'ord_lines.order_id', '=', 'orders.id')
            ->whereRaw(self::ELIGIBLE_ORDER_SQL)
            ->where('ord_lines.order_line_gross', '>', 0)
            ->selectRaw('
                cat_lines.category_id,
                SUM(cat_lines.category_quantity) as total_quantity,
                SUM(
                    GREATEST(0, GREATEST(0, orders.total) - LEAST(GREATEST(0, orders.total), GREATEST(0, COALESCE(ret_agg.completed_refund_sum, 0))))
                    * (cat_lines.category_line_total / ord_lines.order_line_gross)
                ) as allocated_net_revenue
            ')
            ->groupBy('cat_lines.category_id')
            ->get();

        $totalNet = 0.0;
        foreach ($allocatedRows as $row) {
            $categoryId = (int) $row->category_id;
            if (! $results->has($categoryId)) {
                continue;
            }

            $net = (float) ($row->allocated_net_revenue ?? 0);
            if ($net <= 0) {
                continue;
            }

            $results[$categoryId]->revenue = $net;
            $results[$categoryId]->quantity = (int) ($row->total_quantity ?? 0);
            $totalNet += $net;
        }

        foreach ($results as $category) {
            $category->percentage = $totalNet > 0 ? round(($category->revenue / $totalNet) * 100, 1) : 0.0;
        }

        return $results->sortByDesc('revenue')->values();
    }

    /**
     * Net accounting revenue grouped by payment method in a single SQL query.
     */
    public function getPaymentMethodBreakdown(?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        $results = collect(self::PAYMENT_METHODS)->map(static fn (string $name, string $method): object => (object) [
            'method' => $method,
            'name' => $name,
            'revenue' => 0.0,
            'count' => 0,
            'percentage' => 0.0,
        ])->keyBy('method');

        $rows = $this->baseAggregatedOrdersQuery($startDate, $endDate)
            ->whereRaw(self::ELIGIBLE_ORDER_SQL)
            ->selectRaw('
                orders.payment_method,
                COUNT(*) as eligible_count,
                SUM(GREATEST(0, GREATEST(0, orders.total) - LEAST(GREATEST(0, orders.total), GREATEST(0, COALESCE(ret_agg.completed_refund_sum, 0))))) as net_revenue
            ')
            ->groupBy('orders.payment_method')
            ->get();

        $totalNet = 0.0;
        foreach ($rows as $row) {
            $method = (string) $row->payment_method;
            if (! $results->has($method)) {
                $results[$method] = (object) [
                    'method' => $method,
                    'name' => strtoupper(str_replace('_', ' ', $method)),
                    'revenue' => 0.0,
                    'count' => 0,
                    'percentage' => 0.0,
                ];
            }

            $net = (float) ($row->net_revenue ?? 0);
            $results[$method]->revenue = $net;
            $results[$method]->count = (int) ($row->eligible_count ?? 0);
            $totalNet += $net;
        }

        foreach ($results as $method) {
            $method->percentage = $totalNet > 0 ? round(($method->revenue / $totalNet) * 100, 1) : 0.0;
        }

        return $results->sortByDesc('revenue')->values();
    }

    public function getRecentOrders(int $limit = 10): Collection
    {
        return Order::query()
            ->select([
                'id',
                'order_code',
                'user_id',
                'recipient_name',
                'total',
                'status',
                'payment_status',
                'created_at',
            ])
            ->with(['user:id,name'])
            ->latest('created_at')
            ->take($limit)
            ->get();
    }

    /** Products sold on delivered, paid orders only. */
    public function getTopSellingProducts(int $limit = 5): Collection
    {
        return Product::query()
            ->active()
            ->select(['id', 'category_id', 'sku', 'name', 'slug', 'price', 'stock', 'is_active'])
            ->with(['category:id,name', 'primaryImage:id,product_id,path,is_primary'])
            ->withSum([
                'orderItems as delivered_quantity' => static fn ($query) => $query->whereHas(
                    'order',
                    static fn ($orders) => $orders->whereRaw(self::ELIGIBLE_ORDER_SQL)
                ),
            ], 'quantity')
            ->withAvg([
                'reviews as average_rating' => static fn ($query) => $query->where('status', 'published'),
            ], 'rating')
            ->withCount([
                'reviews' => static fn ($query) => $query->where('status', 'published'),
            ])
            ->orderByDesc('delivered_quantity')
            ->take($limit)
            ->get();
    }

    public function getLowStockProducts(int $threshold = 5, int $limit = 5): Collection
    {
        return Product::query()
            ->active()
            ->select(['id', 'category_id', 'sku', 'name', 'slug', 'stock', 'is_active'])
            ->with(['category:id,name'])
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->take($limit)
            ->get();
    }

    /**
     * Paginated reconciliation list (15 items/page) for the web report table.
     */
    public function getOrderReconciliationList(
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        bool $paginate = true,
    ): Collection|LengthAwarePaginator {
        $query = $this->reconciliationEloquentQuery($startDate, $endDate);

        if (! $paginate) {
            $rows = $query->get();
            $rows->each(fn (Order $order) => $this->hydrateComputedAccountingAttributes($order));

            return $rows;
        }

        $orders = $query->paginate(15)->withQueryString();
        $orders->getCollection()->each(fn (Order $order) => $this->hydrateComputedAccountingAttributes($order));

        return $orders;
    }

    /**
     * Memory-safe cursor stream for CSV export: executes 1 flat SQL query with
     * pre-aggregated return deductions (zero N+1 queries per row, O(1) RAM).
     */
    public function cursorOrderReconciliation(?Carbon $startDate = null, ?Carbon $endDate = null): LazyCollection
    {
        return $this->reconciliationEloquentQuery($startDate, $endDate)
            ->cursor()
            ->map(function (Order $order): Order {
                $this->hydrateComputedAccountingAttributes($order);

                return $order;
            });
    }

    private function reconciliationEloquentQuery(?Carbon $startDate, ?Carbon $endDate)
    {
        [$storageStart, $storageEnd] = $this->resolveStorageRange($startDate, $endDate);

        return Order::query()
            ->leftJoinSub($this->completedReturnsSubquery(), 'ret_agg', 'ret_agg.order_id', '=', 'orders.id')
            ->select([
                'orders.id',
                'orders.order_code',
                'orders.recipient_name',
                'orders.phone',
                'orders.payment_method',
                'orders.payment_status',
                'orders.status',
                'orders.total',
                'orders.discount_amount',
                'orders.completed_at',
                'orders.created_at',
            ])
            ->selectRaw('
                COALESCE(ret_agg.completed_refund_sum, 0) as completed_refund_sum,
                CASE WHEN '.self::ELIGIBLE_ORDER_SQL.' THEN 1 ELSE 0 END as is_revenue_eligible
            ')
            ->when($storageStart !== null && $storageEnd !== null, static fn ($query) => $query->whereBetween('orders.created_at', [$storageStart, $storageEnd]))
            ->when($storageStart !== null && $storageEnd === null, static fn ($query) => $query->where('orders.created_at', '>=', $storageStart))
            ->when($storageStart === null && $storageEnd !== null, static fn ($query) => $query->where('orders.created_at', '<=', $storageEnd))
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id');
    }

    private function hydrateComputedAccountingAttributes(Order $order): void
    {
        $gross = max(0.0, (float) $order->total);
        $eligible = (int) ($order->getAttribute('is_revenue_eligible') ?? 0) === 1;
        $recordedRefund = max(0.0, (float) ($order->getAttribute('completed_refund_sum') ?? 0));
        $refund = $eligible ? min($gross, $recordedRefund) : 0.0;
        $net = $eligible ? max(0.0, $gross - $refund) : 0.0;

        $order->setAttribute('accounting_gross_revenue', $gross);
        $order->setAttribute('accounting_refund', $refund);
        $order->setAttribute('accounting_revenue', $net);
    }

    private function baseAggregatedOrdersQuery(?Carbon $startDate, ?Carbon $endDate): QueryBuilder
    {
        [$storageStart, $storageEnd] = $this->resolveStorageRange($startDate, $endDate);

        return DB::table('orders')
            ->leftJoinSub($this->completedReturnsSubquery(), 'ret_agg', 'ret_agg.order_id', '=', 'orders.id')
            ->when($storageStart !== null && $storageEnd !== null, static fn (QueryBuilder $query) => $query->whereBetween('orders.created_at', [$storageStart, $storageEnd]))
            ->when($storageStart !== null && $storageEnd === null, static fn (QueryBuilder $query) => $query->where('orders.created_at', '>=', $storageStart))
            ->when($storageStart === null && $storageEnd !== null, static fn (QueryBuilder $query) => $query->where('orders.created_at', '<=', $storageEnd));
    }

    private function completedReturnsSubquery(): QueryBuilder
    {
        return DB::table('return_requests')
            ->selectRaw("
                order_id,
                SUM(CASE WHEN return_type = 'refund' THEN COALESCE(refund_amount, 0) ELSE 0 END) as completed_refund_sum,
                MAX(CASE WHEN return_type = 'refund' THEN 1 ELSE 0 END) as has_completed_refund,
                MAX(CASE WHEN return_type = 'exchange' THEN 1 ELSE 0 END) as has_completed_exchange
            ")
            ->where('status', 'completed')
            ->groupBy('order_id');
    }

    /**
     * Convert display-timezone (`Asia/Ho_Chi_Minh`) boundaries into the
     * database/application storage timezone (`UTC` in CI/production).
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveStorageRange(?Carbon $startDate, ?Carbon $endDate): array
    {
        $displayTz = $this->displayTimezone();
        $storageTz = $this->storageTimezone();

        $start = $startDate !== null
            ? $startDate->copy()->setTimezone($displayTz)->startOfDay()->setTimezone($storageTz)->toDateTimeString()
            : null;

        $end = $endDate !== null
            ? $endDate->copy()->setTimezone($displayTz)->endOfDay()->setTimezone($storageTz)->toDateTimeString()
            : null;

        return [$start, $end];
    }

    private function displayTimezone(): string
    {
        return (string) config('app.display_timezone', 'Asia/Ho_Chi_Minh');
    }

    private function storageTimezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }

    private function storageTimezoneOffset(): string
    {
        $offset = Carbon::now($this->storageTimezone())->format('P');

        return preg_match('/^[+-]\d{2}:\d{2}$/', $offset) === 1 ? $offset : '+00:00';
    }

    private function displayTimezoneOffset(): string
    {
        $offset = Carbon::now($this->displayTimezone())->format('P');

        return preg_match('/^[+-]\d{2}:\d{2}$/', $offset) === 1 ? $offset : '+07:00';
    }
}
