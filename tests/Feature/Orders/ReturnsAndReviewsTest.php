<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReturnsAndReviewsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_can_submit_multiple_returns_and_evidence_is_private(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $customer = $this->createUser('customer', 'returns@example.com');
        [$product, $order, $orderItem] = $this->createDeliveredOrder($customer, 3, 7);

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order), [
                'return_type' => 'refund',
                'reason' => 'Sản phẩm có vết xước',
                'items' => [['order_item_id' => $orderItem->id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $firstRequest = $order->returnRequests()->latest('id')->firstOrFail();
        $this->assertSame('requested', $firstRequest->status);

        $this->actingAs($customer)
            ->post(route('orders.returns.store', $order), [
                'return_type' => 'exchange',
                'reason' => 'Tôi muốn đổi màu sản phẩm',
                'evidence' => $this->makeValidPngUpload('evidence.png'),
                'items' => [['order_item_id' => $orderItem->id, 'quantity' => 2]],
            ])
            ->assertRedirect();

        $secondRequest = $order->returnRequests()->latest('id')->firstOrFail();
        $this->assertNotSame($firstRequest->id, $secondRequest->id);
        $this->assertSame(2, $secondRequest->items()->firstOrFail()->quantity);
        $this->assertStringStartsWith('returns/evidence/', $secondRequest->evidence_image);
        Storage::disk('local')->assertExists($secondRequest->evidence_image);
        Storage::disk('public')->assertMissing($secondRequest->evidence_image);

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseMissing('product_stock_movements', [
            'return_request_item_id' => $secondRequest->items()->value('id'),
        ]);

        $evidenceUrl = route('orders.returns.evidence', [$order, $secondRequest]);
        $this->actingAs($customer)->get($evidenceUrl)
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

        $otherCustomer = $this->createUser('customer', 'other-returns@example.com');
        $this->actingAs($otherCustomer)->get($evidenceUrl)->assertNotFound();
    }

    public function test_return_quantity_cannot_exceed_remaining_purchased_quantity_and_reason_is_required(): void
    {
        $customer = $this->createUser('customer', 'return-quantity@example.com');
        [, $order, $orderItem] = $this->createDeliveredOrder($customer, 2);

        $this->actingAs($customer)
            ->from(route('orders.show', $order))
            ->post(route('orders.returns.store', $order), [
                'return_type' => 'refund',
                'reason' => '   ',
                'items' => [['order_item_id' => $orderItem->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('reason');

        $request = $this->createReturn($order, $orderItem, 1);

        $this->actingAs($customer)
            ->from(route('orders.show', $order))
            ->post(route('orders.returns.store', $order), [
                'return_type' => 'refund',
                'reason' => 'Còn một lỗi khác',
                'items' => [['order_item_id' => $orderItem->id, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('items');

        [, $otherOrder, $otherOrderItem] = $this->createDeliveredOrder($customer, 1);
        $this->actingAs($customer)
            ->from(route('orders.show', $order))
            ->post(route('orders.returns.store', $order), [
                'return_type' => 'refund',
                'reason' => 'Sản phẩm không thuộc đơn này',
                'items' => [['order_item_id' => $otherOrderItem->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertSame(1, $order->returnRequests()->count());
        $this->assertSame(0, $otherOrder->returnRequests()->count());
        $this->assertDatabaseHas('return_request_items', [
            'return_request_id' => $request->id,
            'order_item_id' => $orderItem->id,
            'quantity' => 1,
        ]);
    }

    public function test_review_requires_a_delivered_order_item_owned_by_the_customer(): void
    {
        $customer = $this->createUser('customer', 'review-owner@example.com');
        $otherCustomer = $this->createUser('customer', 'review-other@example.com');
        [, $undeliveredOrder, $undeliveredItem] = $this->createOrder($customer, 'preparing');
        [, $deliveredOrder, $deliveredItem] = $this->createDeliveredOrder($customer);
        [, $otherDeliveredOrder, $otherItem] = $this->createDeliveredOrder($otherCustomer);

        $this->actingAs($customer)
            ->post(route('reviews.store', [$undeliveredOrder, $undeliveredItem]), [
                'rating' => 5,
                'comment' => 'Chưa nhận hàng',
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('reviews.store', [$deliveredOrder, $otherItem]), [
                'rating' => 5,
                'comment' => 'Không thuộc đơn của tôi',
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('reviews.store', [$deliveredOrder, $deliveredItem]), [
                'rating' => 5,
                'comment' => 'Đúng mô tả, đóng gói cẩn thận.',
            ])
            ->assertRedirect(route('orders.show', $deliveredOrder))
            ->assertSessionHas('success');

        $this->actingAs($customer)
            ->post(route('reviews.store', [$deliveredOrder, $deliveredItem]), [
                'rating' => 4,
                'comment' => 'Gửi trùng',
            ])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $customer->id,
            'product_id' => $deliveredItem->product_id,
            'order_item_id' => $deliveredItem->id,
            'rating' => 5,
        ]);

        $this->assertSame($otherCustomer->id, $otherDeliveredOrder->user_id);
    }

    public function test_stock_changes_only_after_return_is_inspected_and_refund_completion_has_amount(): void
    {
        $admin = $this->createUser('admin', 'return-admin@example.com');
        $customer = $this->createUser('customer', 'return-stock@example.com');
        [$product, $order, $orderItem] = $this->createDeliveredOrder($customer, 1, 4);
        $returnRequest = $this->createReturn($order, $orderItem, 1);

        $this->actingAs($admin)
            ->patch(route('admin.returns.update', $returnRequest), ['status' => 'approved'])
            ->assertSessionHas('success');
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(0, ProductStockMovement::query()->whereNotNull('return_request_item_id')->count());

        $this->patch(route('admin.returns.update', $returnRequest), ['status' => 'received'])
            ->assertSessionHas('success');
        $this->patch(route('admin.returns.update', $returnRequest), ['status' => 'inspected'])
            ->assertSessionHas('success');
        $this->assertSame(4, $product->fresh()->stock);

        $this->actingAs($customer)
            ->get(route('orders.returns.show', [$order, $returnRequest]))
            ->assertOk()
            ->assertSee('return-refund-pending')
            ->assertDontSee('Đã hoàn tiền');

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.returns.update', $returnRequest), ['status' => 'completed'])
            ->assertSessionHasErrors('refund_amount');
        $this->assertSame('inspected', $returnRequest->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);

        $this->actingAs($admin)->patch(route('admin.returns.update', $returnRequest), [
            'status' => 'completed',
            'refund_amount' => 250000,
            'admin_note' => 'Đã nhận và kiểm tra hàng.',
        ])->assertSessionHas('success');

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseHas('product_stock_movements', [
            'return_request_item_id' => $returnRequest->items()->value('id'),
            'movement_type' => 'return_restocked',
            'direction' => 'in',
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('return_requests', [
            'id' => $returnRequest->id,
            'status' => 'completed',
            'refund_amount' => 250000,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.returns.show', [$order, $returnRequest]))
            ->assertOk()
            ->assertSee('Đã hoàn tiền')
            ->assertSee('250.000₫')
            ->assertDontSee('return-refund-pending');
    }

    private function createDeliveredOrder(User $customer, int $quantity = 1, int $stock = 10): array
    {
        return $this->createOrder($customer, 'delivered', $quantity, $stock);
    }

    private function createOrder(User $customer, string $status, int $quantity = 1, int $stock = 10): array
    {
        $category = Category::query()->create([
            'name' => 'Danh mục kiểm thử '.bin2hex(random_bytes(3)),
            'slug' => 'danh-muc-'.bin2hex(random_bytes(5)),
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-'.strtoupper(bin2hex(random_bytes(5))),
            'name' => 'Sofa kiểm thử',
            'slug' => 'sofa-'.bin2hex(random_bytes(5)),
            'price' => 250000,
            'stock' => $stock,
            'is_active' => true,
        ]);
        $order = Order::query()->create([
            'order_code' => 'ORD-'.strtoupper(bin2hex(random_bytes(5))),
            'user_id' => $customer->id,
            'recipient_name' => 'Khách kiểm thử',
            'phone' => '0901234567',
            'address' => '12 Nguyen Trai',
            'subtotal' => 250000 * $quantity,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 250000 * $quantity,
            'status' => $status,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);
        $orderItem = $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_image' => null,
            'sku' => $product->sku,
            'quantity' => $quantity,
            'unit_price' => 250000,
            'line_total' => 250000 * $quantity,
        ]);

        return [$product, $order, $orderItem];
    }

    private function createReturn(Order $order, OrderItem $orderItem, int $quantity): ReturnRequest
    {
        $returnRequest = $order->returnRequests()->create([
            'return_code' => 'RTN-'.strtoupper(bin2hex(random_bytes(5))),
            'user_id' => $order->user_id,
            'return_type' => 'refund',
            'status' => 'requested',
            'reason' => 'Sản phẩm bị lỗi',
            'requested_at' => now(),
        ]);
        ReturnRequestItem::query()->create([
            'return_request_id' => $returnRequest->id,
            'order_item_id' => $orderItem->id,
            'quantity' => $quantity,
        ]);

        return $returnRequest;
    }

    private function createUser(string $role, string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeValidPngUpload(string $name, int $width = 2, int $height = 2): UploadedFile
    {
        $pngChunk = static fn (string $type, string $data): string => pack('N', strlen($data))
            .$type
            .$data
            .pack('N', crc32($type.$data));

        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $scanline = "\x00".str_repeat("\xC8\x9B\x53", $width);
        $rawImage = str_repeat($scanline, $height);
        $idat = (string) gzcompress($rawImage, 6);
        $pngBinary = "\x89PNG\r\n\x1a\n"
            .$pngChunk('IHDR', $ihdr)
            .$pngChunk('IDAT', $idat)
            .$pngChunk('IEND', '');

        return UploadedFile::fake()->createWithContent($name, $pngBinary);
    }
}
