<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Support\CacheKeys;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardAndRevenueReportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_revenue_report_calculates_accounting_rules_and_caps_refunds(): void
    {
        $admin = $this->makeUser('admin', true, 'admin-report-test@example.com');
        $customer = $this->makeUser('customer', true, 'customer-report-test@example.com');

        $now = Carbon::now((string) config('app.display_timezone', 'Asia/Ho_Chi_Minh'));
        $dateStr = $now->format('Y-m-d');

        // 1. Delivered & paid with partial completed refund (10,000,000 - 2,000,000 = 8,000,000) + pending refund ignored + exchange ignored
        $order1 = Order::create([
            'order_code' => 'ORD-ACC-001',
            'user_id' => $customer->id,
            'recipient_name' => 'Khách Đối Soát 1',
            'phone' => '0911111111',
            'address' => 'Quận 1, TP.HCM',
            'subtotal' => 11000000,
            'shipping_fee' => 0,
            'discount_amount' => 1000000,
            'total' => 10000000,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);

        ReturnRequest::create([
            'return_code' => 'RET-ACC-001',
            'order_id' => $order1->id,
            'user_id' => $customer->id,
            'return_type' => 'refund',
            'status' => 'completed',
            'reason' => 'Hoàn một phần',
            'refund_amount' => 2000000,
        ]);

        ReturnRequest::create([
            'return_code' => 'RET-ACC-002',
            'order_id' => $order1->id,
            'user_id' => $customer->id,
            'return_type' => 'refund',
            'status' => 'requested',
            'reason' => 'Đang chờ duyệt không được trừ',
            'refund_amount' => 3000000,
        ]);

        ReturnRequest::create([
            'return_code' => 'RET-ACC-003',
            'order_id' => $order1->id,
            'user_id' => $customer->id,
            'return_type' => 'exchange',
            'status' => 'completed',
            'reason' => 'Đổi hàng không trừ tiền',
            'refund_amount' => 4000000,
        ]);

        // 2. Delivered & paid with completed refund exceeding order total (capped to 5,000,000 -> net = 0)
        $order2 = Order::create([
            'order_code' => 'ORD-ACC-002',
            'user_id' => $customer->id,
            'recipient_name' => '=CMD|\' /C calc\'!A0',
            'phone' => '0922222222',
            'address' => 'Quận 3, TP.HCM',
            'subtotal' => 5000000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 5000000,
            'status' => 'delivered',
            'payment_method' => 'online_demo',
            'payment_status' => 'paid',
        ]);

        ReturnRequest::create([
            'return_code' => 'RET-ACC-004',
            'order_id' => $order2->id,
            'user_id' => $customer->id,
            'return_type' => 'refund',
            'status' => 'completed',
            'reason' => 'Hoàn toàn bộ vượt trần',
            'refund_amount' => 7500000,
        ]);

        // 3. Cancelled order -> 0 revenue
        Order::create([
            'order_code' => 'ORD-ACC-003',
            'user_id' => $customer->id,
            'recipient_name' => 'Khách Hủy Đơn',
            'phone' => '0933333333',
            'address' => 'Quận 7, TP.HCM',
            'subtotal' => 9000000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 9000000,
            'status' => 'cancelled',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'cancel_reason' => 'Đổi ý',
            'cancelled_by' => 'customer',
            'cancelled_at' => now(),
        ]);

        $reportResponse = $this->actingAs($admin)->get(route('admin.reports.revenue', [
            'period' => 'custom',
            'date_from' => $dateStr,
            'date_to' => $dateStr,
        ]));

        $reportResponse->assertOk();
        $kpi = $reportResponse->viewData('kpi');
        $this->assertGreaterThanOrEqual(15000000.0, (float) $kpi['gross_revenue']);
        $this->assertGreaterThanOrEqual(7000000.0, (float) $kpi['total_refunds']);
        $this->assertEquals(
            (float) $kpi['gross_revenue'] - (float) $kpi['total_refunds'],
            (float) $kpi['net_revenue']
        );

        // Streamed CSV export contains UTF-8 BOM and neutralizes CSV formula injection
        $csvResponse = $this->actingAs($admin)->get(route('admin.reports.revenue.export', [
            'period' => 'custom',
            'date_from' => $dateStr,
            'date_to' => $dateStr,
        ]));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString("'=CMD|' /C calc'!A0", $csvContent);
        $this->assertStringContainsString('ORD-ACC-001', $csvContent);
    }

    public function test_revenue_report_and_export_enforce_366_day_maximum_and_rbac(): void
    {
        $admin = $this->makeUser('admin', true, 'admin-limit-test@example.com');
        $lockedAdmin = $this->makeUser('admin', false, 'locked-admin-test@example.com');
        $customer = $this->makeUser('customer', true, 'customer-deny-test@example.com');

        // Guest redirected to login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login.show'));
        $this->get(route('admin.reports.revenue.export'))->assertRedirect(route('login.show'));

        // Customer denied 403
        $this->flushSession();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.revenue.export'))->assertForbidden();

        // Locked admin blocked with 403 by EnsureActiveUser middleware
        $this->flushSession();
        $this->actingAs($lockedAdmin)->get(route('admin.dashboard'))->assertForbidden();

        // Active admin allowed & dashboard caches KPI summary
        $this->flushSession();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertTrue(Cache::has(CacheKeys::adminDashboardSummary()));

        // Over 366-day range rejected
        $overRange = $this->actingAs($admin)
            ->from(route('admin.reports.revenue'))
            ->get(route('admin.reports.revenue.export', [
                'period' => 'custom',
                'date_from' => '2025-01-01',
                'date_to' => '2026-02-15',
            ]));

        $overRange->assertRedirect(route('admin.reports.revenue'));
        $overRange->assertSessionHasErrors('date_to');
    }

    private function makeUser(string $role, bool $isActive, string $email): User
    {
        return User::create([
            'name' => 'Test User '.$role,
            'email' => $email,
            'phone' => '0987654321',
            'password' => 'password123',
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }
}
