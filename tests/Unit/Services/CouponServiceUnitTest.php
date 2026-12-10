<?php

namespace Tests\Unit\Services;

use App\Models\Coupon;
use App\Services\CouponService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CouponServiceUnitTest extends TestCase
{
    use DatabaseTransactions;

    public function test_normalize_code_trims_and_uppercases(): void
    {
        $service = new CouponService;

        $this->assertSame('AURA_VIP-2026', $service->normalizeCode('  aura_vip-2026  '));
        $this->assertSame('', $service->normalizeCode('   '));
    }

    public function test_empty_or_inactive_or_unscheduled_coupon_is_rejected(): void
    {
        $service = new CouponService;
        $now = Carbon::now();

        $this->assertThrowsCouponError(fn () => $service->validateAndCalculate('   ', 5000000, $now));

        Coupon::create([
            'code' => 'INACTIVE10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 0,
            'is_active' => false,
        ]);
        $this->assertThrowsCouponError(fn () => $service->validateAndCalculate('inactive10', 5000000, $now));

        Coupon::create([
            'code' => 'FUTURE10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 0,
            'starts_at' => $now->copy()->addHour(),
            'ends_at' => $now->copy()->addDays(5),
            'is_active' => true,
        ]);
        $this->assertThrowsCouponError(fn () => $service->validateAndCalculate('FUTURE10', 5000000, $now));
    }

    public function test_fixed_and_percent_discounts_never_exceed_order_subtotal_or_max_cap(): void
    {
        $service = new CouponService;
        $now = Carbon::now();

        Coupon::create([
            'code' => 'FIXED900K',
            'discount_type' => 'fixed',
            'discount_value' => 900000,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        // Fixed 900k coupon on a 400k subtotal is capped at 400k so final_subtotal = 0
        $fixedCalc = $service->validateAndCalculate('fixed900k', 400000, $now);
        $this->assertEquals(400000.0, $fixedCalc['discount_amount']);
        $this->assertEquals(0.0, $fixedCalc['final_subtotal']);

        Coupon::create([
            'code' => 'PCT15CAP300K',
            'discount_type' => 'percent',
            'discount_value' => 15,
            'max_discount' => 300000,
            'min_order_amount' => 1000000,
            'is_active' => true,
        ]);

        // 15% of 1,200,000 = 180,000 (below 300,000 cap)
        $uncapped = $service->validateAndCalculate('PCT15CAP300K', 1200000, $now);
        $this->assertEquals(180000.0, $uncapped['discount_amount']);
        $this->assertEquals(1020000.0, $uncapped['final_subtotal']);

        // 15% of 5,000,000 = 750,000 -> capped at 300,000
        $capped = $service->validateAndCalculate('PCT15CAP300K', 5000000, $now);
        $this->assertEquals(300000.0, $capped['discount_amount']);
        $this->assertEquals(4700000.0, $capped['final_subtotal']);
    }

    private function assertThrowsCouponError(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected ValidationException on coupon_code.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon_code', $exception->errors());
        }
    }
}
