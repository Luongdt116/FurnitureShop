<?php

namespace Tests\Feature\Checkout;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\Support\CreatesTv2Fixtures;
use Tests\TestCase;

class CheckoutLifecycleTest extends TestCase
{
    use CreatesTv2Fixtures;
    use DatabaseTransactions;

    public function test_checkout_snapshots_server_price_deducts_stock_and_replay_returns_same_order(): void
    {
        Mail::fake();
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 5, price: '2000000.00');
        $this->tv2Cart($user, $product, 2);
        $key = '5c5f188c-0b92-4d94-a916-258b81af7264';
        $shipping = [...$this->tv2Shipping('online_demo', $key), 'total' => '1.00', 'price' => '1.00', 'stock' => 999];

        $response = $this->actingAs($user)->post(route('checkout.process'), $shipping);
        $order = Order::query()->where('idempotency_key', $key)->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('4000000.00', $order->total);
        $this->assertSame('1 Đường Test, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', $order->address);
        $this->assertSame(2, $order->items()->firstOrFail()->quantity);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('product_stock_movements', [
            'order_item_id' => $order->items()->value('id'),
            'movement_type' => 'order_deducted',
            'direction' => 'out',
            'quantity' => 2,
        ]);
        $this->assertSame(1, $order->payments()->count());
        $this->assertSame('pending', $order->payments()->value('status'));
        $this->assertTrue($order->payment_expires_at->equalTo($order->created_at->copy()->addMinutes(30)));

        $this->actingAs($user)->post(route('checkout.process'), $shipping)
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(1, Order::query()->where('idempotency_key', $key)->count());
        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->count());
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(1, $order->items()->count());
    }

    public function test_checkout_coupon_is_revalidated_and_redeemed_once_using_database_cart_total(): void
    {
        Mail::fake();
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 5, price: '2000000.00');
        $this->tv2Cart($user, $product, 1);
        $coupon = Coupon::query()->create([
            'code' => 'TV2TEN',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 500000,
            'min_order_amount' => 1000000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'usage_limit' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);
        $key = '12446d75-cda3-4a3e-91e1-10f13ded87d7';

        $this->actingAs($user)->withSession(['applied_coupon' => ['code' => $coupon->code]])
            ->post(route('checkout.process'), $this->tv2Shipping('cod', $key))
            ->assertRedirect();

        $order = Order::query()->where('idempotency_key', $key)->firstOrFail();
        $this->assertSame('200000.00', $order->discount_amount);
        $this->assertSame('1800000.00', $order->total);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame($coupon->id, $order->coupon_id);
    }

    public function test_checkout_rolls_back_order_and_stock_when_product_stock_is_insufficient(): void
    {
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 1);
        $this->tv2Cart($user, $product, 2);
        $key = 'a10fe2f0-250d-41d4-97a0-2e47db0d47c7';
        $coupon = Coupon::query()->create([
            'code' => 'ROLLBACK10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 0,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'used_count' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($user)->withSession(['applied_coupon' => ['code' => $coupon->code]])
            ->from(route('checkout.index'))
            ->post(route('checkout.process'), $this->tv2Shipping('cod', $key))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseMissing('orders', ['idempotency_key' => $key]);
        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 2]);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_two_checkouts_cannot_oversell_the_same_product(): void
    {
        Mail::fake();
        $firstCustomer = $this->tv2User();
        $secondCustomer = $this->tv2User();
        $product = $this->tv2Product(stock: 5);
        $this->tv2Cart($firstCustomer, $product, 4);
        $this->tv2Cart($secondCustomer, $product, 4);

        $this->actingAs($firstCustomer)
            ->post(route('checkout.process'), $this->tv2Shipping('cod'))
            ->assertRedirect();
        $this->flushSession();
        $this->actingAs($secondCustomer)->from(route('checkout.index'))
            ->post(route('checkout.process'), $this->tv2Shipping('cod'))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('cart');

        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(1, Order::query()->count());
        $this->assertDatabaseHas('carts', [
            'user_id' => $secondCustomer->id,
            'product_id' => $product->id,
            'quantity' => 4,
        ]);
    }

    public function test_checkout_requires_active_authenticated_customer_and_valid_payment_method(): void
    {
        $user = $this->tv2User();
        $product = $this->tv2Product();
        $this->tv2Cart($user, $product);
        $this->actingAs($user)->from(route('checkout.index'))
            ->post(route('checkout.process'), $this->tv2Shipping('vnpay'))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_guest_and_inactive_user_cannot_open_checkout(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login.show'));

        $inactiveUser = $this->tv2User(active: false);
        $this->actingAs($inactiveUser)->get(route('checkout.index'))->assertForbidden();
    }

    public function test_checkout_view_receives_saved_addresses_payment_options_and_db_cart_summary(): void
    {
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: 5, price: '2000000.00');
        $this->tv2Cart($user, $product, 2);
        $defaultAddress = $user->addresses()->create([
            'recipient_name' => 'Nguyễn Khách Hàng',
            'phone' => '0912345678',
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận 1',
            'ward' => 'Phường Bến Nghé',
            'address_line' => '1 Đường Test',
            'is_default' => true,
        ]);

        $this->actingAs($user)->get(route('checkout.index'))
            ->assertOk()
            ->assertViewHas('addresses', fn ($addresses) => $addresses->contains('id', $defaultAddress->id))
            ->assertViewHas('defaultAddress', fn ($address) => $address->id === $defaultAddress->id)
            ->assertViewHas('paymentMethods', fn ($methods) => array_column($methods, 'value') === ['cod', 'online_demo'])
            ->assertViewHas('subtotal', '4000000.00')
            ->assertViewHas('summaryItems', fn ($items) => $items->sum('quantity') === 2);

        $this->assertSame(5, $product->fresh()->stock);
    }
}
