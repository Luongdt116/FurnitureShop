<?php

namespace Tests\Feature\Orders;

use App\Http\Controllers\OrderLookupController;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerOrderAndLookupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_lookup_routes_use_controller_and_named_throttle(): void
    {
        $getRoute = Route::getRoutes()->getByName('orders.lookup');
        $postRoute = Route::getRoutes()->getByName('orders.lookup.verify');

        $this->assertNotNull($getRoute);
        $this->assertSame(OrderLookupController::class.'@index', $getRoute->getActionName());
        $this->assertNotNull($postRoute);
        $this->assertSame(OrderLookupController::class.'@verify', $postRoute->getActionName());
        $this->assertContains('throttle:orders-lookup', $postRoute->gatherMiddleware());
    }

    public function test_guest_can_verify_phone_and_only_see_masked_order_details(): void
    {
        $customer = $this->createCustomer('lookup-customer@example.com');
        $order = $this->createOrder($customer, [
            'order_code' => 'ORD-GUEST-LOOKUP-01',
            'phone' => '0901234567',
            'address' => '12 Nguyen Trai, Quan 1',
            'status' => 'shipping',
        ]);

        $this->get(route('orders.lookup'))
            ->assertOk()
            ->assertSee('Tra cứu đơn hàng')
            ->assertSee(route('orders.lookup.verify'), false);

        $this->post(route('orders.lookup.verify'), [
            'order_code' => '  ord-guest-lookup-01  ',
            'contact' => '+84 901 234 567',
        ])->assertRedirect(route('orders.lookup'))
            ->assertSessionHas('verified_guest_order_lookup.order_id', $order->id);

        $this->get(route('orders.lookup'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Đang giao')
            ->assertSee('******4567')
            ->assertDontSee('0901234567')
            ->assertDontSee('12 Nguyen Trai, Quan 1')
            ->assertDontSee('lookup-customer@example.com');
    }

    public function test_failed_lookup_returns_generic_error_and_clears_previous_verification(): void
    {
        $customer = $this->createCustomer('lookup-failure@example.com');
        $order = $this->createOrder($customer);

        $this->withSession([
            'verified_guest_order_lookup' => [
                'order_id' => $order->id,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ])->from(route('orders.lookup'))->post(route('orders.lookup.verify'), [
            'order_code' => $order->order_code,
            'contact' => 'wrong-contact',
        ])->assertRedirect(route('orders.lookup'))
            ->assertSessionHasErrors('lookup')
            ->assertSessionMissing('verified_guest_order_lookup');

        $this->get(route('orders.lookup'))
            ->assertOk()
            ->assertDontSee('orders-lookup-result')
            ->assertDontSee('******4567');
    }

    public function test_customer_orders_are_scoped_and_cancellation_requires_a_reason(): void
    {
        $customer = $this->createCustomer('order-owner@example.com');
        $otherCustomer = $this->createCustomer('other-order-owner@example.com');
        $ownedOrder = $this->createOrder($customer, ['order_code' => 'ORD-OWNED-0001']);
        $otherOrder = $this->createOrder($otherCustomer, ['order_code' => 'ORD-OTHER-0001']);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($ownedOrder->order_code)
            ->assertDontSee($otherOrder->order_code);

        $this->actingAs($customer)
            ->get(route('orders.show', $otherOrder))
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('orders.cancel', $ownedOrder), ['reason' => '   '])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('orders', [
            'id' => $ownedOrder->id,
            'status' => 'preparing',
        ]);
    }

    public function test_customer_cancellation_uses_service_and_records_reason(): void
    {
        $customer = $this->createCustomer('cancel-order@example.com');
        $order = $this->createOrder($customer);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order), ['reason' => 'Tôi muốn đổi địa chỉ giao hàng'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'cancelled_by' => 'customer',
            'cancel_reason' => 'Tôi muốn đổi địa chỉ giao hàng',
        ]);
    }

    private function createOrder(User $customer, array $attributes = []): Order
    {
        return Order::query()->create(array_merge([
            'order_code' => 'ORD-LOOKUP-'.strtoupper(bin2hex(random_bytes(4))),
            'user_id' => $customer->id,
            'recipient_name' => 'Khách tra cứu',
            'phone' => '0901234567',
            'address' => '12 Nguyen Trai, Quan 1',
            'subtotal' => 12500000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 12500000,
            'status' => 'preparing',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
        ], $attributes));
    }

    private function createCustomer(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => 'customer',
            'is_active' => true,
        ]);
    }
}
