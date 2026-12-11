<?php

namespace Tests\Unit\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\RevenueCalculationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RevenueCalculationServiceUnitTest extends TestCase
{
    use DatabaseTransactions;

    public function test_empty_date_window_returns_zero_metrics_without_division_by_zero(): void
    {
        $service = new RevenueCalculationService;
        $farFutureStart = Carbon::parse('2099-01-01', 'Asia/Ho_Chi_Minh');
        $farFutureEnd = Carbon::parse('2099-01-31', 'Asia/Ho_Chi_Minh');

        $metrics = $service->getSummaryMetrics($farFutureStart, $farFutureEnd);

        $this->assertSame(0.0, $metrics['gross_revenue']);
        $this->assertSame(0.0, $metrics['total_refunds']);
        $this->assertSame(0.0, $metrics['net_revenue']);
        $this->assertSame(0, $metrics['total_orders_count']);
        $this->assertSame(0, $metrics['delivered_orders_count']);
        $this->assertEquals(0, $metrics['aov']);
        $this->assertSame(0.0, $metrics['return_rate']);
        $this->assertSame(0.0, $metrics['cancellation_rate']);
    }

    public function test_multiple_returns_do_not_duplicate_order_gross_and_category_share_allocates_net(): void
    {
        $service = new RevenueCalculationService;
        $displayTz = (string) config('app.display_timezone', 'Asia/Ho_Chi_Minh');
        $windowDay = Carbon::parse('2035-06-15 10:00:00', $displayTz);
        $storedTimestamp = $windowDay->copy()->setTimezone((string) config('app.timezone', 'UTC'));

        $customer = User::create([
            'name' => 'Khách Kế Toán Unit',
            'email' => 'rev-unit-customer@example.com',
            'phone' => '0901234567',
            'password' => 'password123',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $catLiving = Category::create([
            'name' => 'Phòng Khách Unit',
            'slug' => 'phong-khach-unit-rev',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $catDining = Category::create([
            'name' => 'Phòng Ăn Unit',
            'slug' => 'phong-an-unit-rev',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $prodLiving = Product::create([
            'category_id' => $catLiving->id,
            'sku' => 'REV-UNIT-PK',
            'name' => 'Sofa Unit',
            'slug' => 'sofa-unit-rev',
            'price' => 6000000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $prodDining = Product::create([
            'category_id' => $catDining->id,
            'sku' => 'REV-UNIT-PA',
            'name' => 'Bàn Ăn Unit',
            'slug' => 'ban-an-unit-rev',
            'price' => 4000000,
            'stock' => 5,
            'is_active' => true,
        ]);

        // Order paid via Payment record even though orders.payment_status is still 'pending'
        $eligibleOrder = Order::create([
            'order_code' => 'ORD-UNIT-ELIG',
            'user_id' => $customer->id,
            'recipient_name' => 'Khách Kế Toán Unit',
            'phone' => '0901234567',
            'address' => 'Quận 1, TP.HCM',
            'subtotal' => 10000000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 10000000,
            'status' => 'delivered',
            'payment_method' => 'vietqr',
            'payment_status' => 'pending',
        ]);
        Order::query()->whereKey($eligibleOrder->id)->update(['created_at' => $storedTimestamp]);

        Payment::create([
            'order_id' => $eligibleOrder->id,
            'method' => 'vietqr',
            'provider' => 'demo',
            'status' => 'paid',
            'amount' => 10000000,
            'paid_at' => $storedTimestamp,
        ]);

        OrderItem::create([
            'order_id' => $eligibleOrder->id,
            'product_id' => $prodLiving->id,
            'product_name' => $prodLiving->name,
            'sku' => $prodLiving->sku,
            'quantity' => 1,
            'unit_price' => 6000000,
            'line_total' => 6000000,
        ]);

        OrderItem::create([
            'order_id' => $eligibleOrder->id,
            'product_id' => $prodDining->id,
            'product_name' => $prodDining->name,
            'sku' => $prodDining->sku,
            'quantity' => 1,
            'unit_price' => 4000000,
            'line_total' => 4000000,
        ]);

        // Two separate completed refund requests on the SAME order (1,000,000 + 1,000,000 = 2,000,000)
        ReturnRequest::create([
            'return_code' => 'RET-UNIT-1',
            'order_id' => $eligibleOrder->id,
            'user_id' => $customer->id,
            'return_type' => 'refund',
            'status' => 'completed',
            'reason' => 'Đợt hoàn 1',
            'refund_amount' => 1000000,
        ]);

        ReturnRequest::create([
            'return_code' => 'RET-UNIT-2',
            'order_id' => $eligibleOrder->id,
            'user_id' => $customer->id,
            'return_type' => 'refund',
            'status' => 'completed',
            'reason' => 'Đợt hoàn 2',
            'refund_amount' => 1000000,
        ]);

        // Unpaid delivered order must NOT be counted
        $unpaidDelivered = Order::create([
            'order_code' => 'ORD-UNIT-UNPAID',
            'user_id' => $customer->id,
            'recipient_name' => 'Khách Chưa Thu Tiền',
            'phone' => '0901234567',
            'address' => 'Quận 2, TP.HCM',
            'subtotal' => 7000000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 7000000,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
        ]);
        Order::query()->whereKey($unpaidDelivered->id)->update(['created_at' => $storedTimestamp]);

        $metrics = $service->getSummaryMetrics($windowDay, $windowDay);

        // Gross must stay 10,000,000 (not duplicated to 20,000,000 by 2 return rows!)
        $this->assertEquals(10000000.0, $metrics['gross_revenue']);
        $this->assertEquals(2000000.0, $metrics['total_refunds']);
        $this->assertEquals(8000000.0, $metrics['net_revenue']);
        $this->assertSame(1, $metrics['delivered_orders_count']);
        $this->assertSame(2, $metrics['total_orders_count']);

        // Category share allocates 8,000,000 net 60% / 40% -> 4,800,000 & 3,200,000
        $categories = $service->getCategoryBreakdown($windowDay, $windowDay)->keyBy('id');
        $this->assertEquals(4800000.0, round((float) $categories[$catLiving->id]->revenue, 2));
        $this->assertEquals(3200000.0, round((float) $categories[$catDining->id]->revenue, 2));

        // Payment breakdown attributes 8,000,000 net to vietqr
        $payments = $service->getPaymentMethodBreakdown($windowDay, $windowDay)->keyBy('method');
        $this->assertEquals(8000000.0, (float) $payments['vietqr']->revenue);
        $this->assertSame(1, $payments['vietqr']->count);
    }
}
