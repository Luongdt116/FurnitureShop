<?php

namespace Tests\Feature\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderPlacementService;
use App\Support\Money;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\CreatesTv2Fixtures;
use Tests\TestCase;

class PaymentLifecycleTest extends TestCase
{
    use CreatesTv2Fixtures;
    use DatabaseTransactions;

    public function test_signed_payment_callback_is_idempotent_and_rejects_invalid_signatures(): void
    {
        Mail::fake();
        config(['services.payment_callback.secret' => 'tv2-callback-test-secret']);
        [$user, $product, $order, $payment] = $this->placeOnlineOrder();
        $payload = $this->signedPayload($payment, $order, 'TX-TV2-001', 'paid');

        $this->postJson('/api/payments/callback', [...$payload, 'signature' => str_repeat('0', 64)])
            ->assertUnauthorized();
        $this->assertSame('pending', $payment->fresh()->status);

        $this->postJson('/api/payments/callback', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('late', false);

        $this->postJson('/api/payments/callback', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'paid');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('TX-TV2-001', $payment->fresh()->transaction_code);
        $this->assertSame(1, Payment::query()->where('transaction_code', 'TX-TV2-001')->count());
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_callback_rejects_wrong_order_amount_and_reused_transaction_code(): void
    {
        Mail::fake();
        config(['services.payment_callback.secret' => 'tv2-callback-test-secret']);
        [, , $firstOrder, $firstPayment] = $this->placeOnlineOrder();
        [, , $secondOrder, $secondPayment] = $this->placeOnlineOrder();

        $wrongOrder = $this->signedPayload($firstPayment, $firstOrder, 'TX-TV2-WRONG-ORDER', 'paid', orderCode: 'AL-00000000-FORGED');
        $this->postJson('/api/payments/callback', $wrongOrder)->assertUnprocessable();

        $wrongAmount = $this->signedPayload($firstPayment, $firstOrder, 'TX-TV2-WRONG-AMOUNT', 'paid', '1.00');
        $this->postJson('/api/payments/callback', $wrongAmount)->assertUnprocessable();

        $this->postJson('/api/payments/callback', $this->signedPayload($firstPayment, $firstOrder, 'TX-TV2-UNIQUE', 'paid'))
            ->assertOk();
        $this->postJson('/api/payments/callback', $this->signedPayload($secondPayment, $secondOrder, 'TX-TV2-UNIQUE', 'paid'))
            ->assertStatus(409);

        $this->assertSame('pending', $secondPayment->fresh()->status);
    }

    public function test_expiry_command_cancels_unpaid_online_order_and_restocks_exactly_once(): void
    {
        Mail::fake();
        [$user, $product, $order] = $this->placeOnlineOrder(quantity: 2, stock: 5);
        $this->travel(31)->minutes();

        $this->artisan('payments:expire-online')->assertExitCode(0);

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('expired', $order->payment_status);
        $this->assertSame('system', $order->cancelled_by);
        $this->assertSame('Quá thời gian thanh toán', $order->cancel_reason);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'actor_type' => 'system',
            'to_status' => 'cancelled',
        ]);
        $this->assertSame(1, $this->movementCount($order, 'order_cancelled_restocked'));

        $this->artisan('payments:expire-online')->assertExitCode(0);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(1, $this->movementCount($order, 'order_cancelled_restocked'));
    }

    public function test_expiry_command_does_not_cancel_online_orders_before_deadline(): void
    {
        Mail::fake();
        [$product, $order] = array_slice($this->placeOnlineOrder(quantity: 2, stock: 5), 1, 2);
        $this->travel(29)->minutes();

        $this->artisan('payments:expire-online')->assertExitCode(0);

        $this->assertSame('preparing', $order->fresh()->status);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, $this->movementCount($order, 'order_cancelled_restocked'));
    }

    public function test_late_paid_callback_cancels_order_reconciles_payment_and_restock_once(): void
    {
        Mail::fake();
        config(['services.payment_callback.secret' => 'tv2-callback-test-secret']);
        [, $product, $order, $payment] = $this->placeOnlineOrder(quantity: 2, stock: 5);
        $this->travel(31)->minutes();

        $response = $this->postJson('/api/payments/callback', $this->signedPayload($payment, $order, 'TX-TV2-LATE', 'paid'));

        $response->assertOk()->assertJsonPath('status', 'refund_pending')->assertJsonPath('late', true);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('refund_pending', $order->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->needs_reconciliation);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(1, $this->movementCount($order, 'order_cancelled_restocked'));
    }

    public function test_customer_cancellation_is_idempotent_for_stock(): void
    {
        Mail::fake();
        [$owner, $product, $order] = $this->placeOnlineOrder(quantity: 2, stock: 5);
        $this->actingAs($owner)->post(route('orders.cancel', $order), ['reason' => 'Khách đổi ý'])
            ->assertRedirect(route('orders.show', $order));
        $this->actingAs($owner)->post(route('orders.cancel', $order), ['reason' => 'Gửi lặp'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('customer', $order->fresh()->cancelled_by);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(1, $this->movementCount($order, 'order_cancelled_restocked'));
    }

    public function test_customer_cannot_cancel_another_users_order_by_id(): void
    {
        Mail::fake();
        [, , $order] = $this->placeOnlineOrder();
        $otherCustomer = $this->tv2User();

        $this->actingAs($otherCustomer)->post(route('orders.cancel', $order), ['reason' => 'Không phải đơn của tôi'])
            ->assertNotFound();
    }

    /** @return array{0:User,1:Product,2:Order,3:Payment} */
    private function placeOnlineOrder(int $quantity = 1, int $stock = 10): array
    {
        $user = $this->tv2User();
        $product = $this->tv2Product(stock: $stock);
        $this->tv2Cart($user, $product, $quantity);
        $key = fake()->uuid();
        $order = app(OrderPlacementService::class)->place(
            $user,
            $this->tv2Shipping('online_demo', $key),
            $key,
            'payment-test-session-'.$key
        );

        return [$user, $product, $order, $order->payments()->firstOrFail()];
    }

    /** @return array<string, string|int> */
    private function signedPayload(
        Payment $payment,
        Order $order,
        string $transactionCode,
        string $status,
        ?string $amount = null,
        ?string $orderCode = null
    ): array {
        $amount ??= (string) $payment->amount;
        $orderCode ??= $order->order_code;
        $canonical = implode('|', [
            $payment->id,
            $orderCode,
            $transactionCode,
            $status,
            Money::fromMinorUnits(Money::toMinorUnits($amount)),
        ]);

        return [
            'payment_id' => $payment->id,
            'order_code' => $orderCode,
            'transaction_code' => $transactionCode,
            'status' => $status,
            'amount' => $amount,
            'signature' => hash_hmac('sha256', $canonical, (string) config('services.payment_callback.secret')),
        ];
    }

    private function movementCount(Order $order, string $movementType): int
    {
        return (int) DB::table('product_stock_movements')
            ->join('order_items', 'order_items.id', '=', 'product_stock_movements.order_item_id')
            ->where('order_items.order_id', $order->id)
            ->where('product_stock_movements.movement_type', $movementType)
            ->count();
    }
}
