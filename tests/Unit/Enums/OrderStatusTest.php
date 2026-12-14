<?php

namespace Tests\Unit\Enums;

use App\Enums\CancelledBy;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_order_status_only_allows_forward_fulfillment_transitions(): void
    {
        $this->assertSame([OrderStatus::AwaitingShipment], OrderStatus::Preparing->allowedNext());
        $this->assertSame([OrderStatus::Shipping], OrderStatus::AwaitingShipment->allowedNext());
        $this->assertSame([OrderStatus::Delivered], OrderStatus::Shipping->allowedNext());
        $this->assertSame([], OrderStatus::Delivered->allowedNext());
        $this->assertSame([], OrderStatus::Cancelled->allowedNext());
    }

    public function test_checkout_methods_exclude_unimplemented_online_providers(): void
    {
        $this->assertSame(['cod', 'online_demo'], PaymentMethod::checkoutValues());
        $this->assertFalse(PaymentMethod::Cod->isOnline());
        $this->assertTrue(PaymentMethod::OnlineDemo->isOnline());
        $this->assertTrue(PaymentMethod::VnPay->isOnline());
    }

    public function test_persisted_payment_and_cancellation_values_have_labels(): void
    {
        $this->assertSame('Chờ thanh toán', PaymentStatus::Pending->label());
        $this->assertSame('Chờ hoàn tiền', PaymentStatus::RefundPending->label());
        $this->assertSame('Hệ thống', CancelledBy::System->label());
    }
}
