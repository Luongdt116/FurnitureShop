<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class Tv3RbacMatrixTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tv3_admin_endpoints_enforce_guest_customer_locked_admin_and_active_admin_roles(): void
    {
        $customer = $this->createUser('customer', true);
        $targetCustomer = $this->createUser('customer', true);
        $lockedAdmin = $this->createUser('admin', false);
        $admin = $this->createUser('admin', true);
        $order = $this->createOrder($customer);
        $cancelOrder = $this->createOrder($customer);
        $returnRequest = $this->createReturn($order);

        $getEndpoints = [
            route('admin.orders.index'),
            route('admin.orders.show', $order),
            route('admin.users.index'),
        ];

        foreach ($getEndpoints as $url) {
            Auth::logout();
            $this->get($url)->assertRedirect(route('login.show'));

            $this->actingAs($customer)->get($url)->assertForbidden();
            $this->actingAs($lockedAdmin)->get($url)->assertForbidden();
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $mutations = [
            [
                'method' => 'PATCH',
                'url' => route('admin.orders.status', $order),
                'payload' => ['status' => 'awaiting_shipment'],
            ],
            [
                'method' => 'PATCH',
                'url' => route('admin.orders.tracking', $order),
                'payload' => ['shipping_carrier' => 'Test carrier', 'tracking_code' => 'TRACK-123'],
            ],
            [
                'method' => 'POST',
                'url' => route('admin.orders.cancel', $cancelOrder),
                'payload' => ['reason' => 'Khách yêu cầu hủy'],
            ],
            [
                'method' => 'PATCH',
                'url' => route('admin.returns.update', $returnRequest),
                'payload' => ['status' => 'approved'],
            ],
            [
                'method' => 'PATCH',
                'url' => route('admin.users.update', $targetCustomer),
                'payload' => ['role' => 'admin', 'is_active' => 1],
            ],
        ];

        foreach ($mutations as $mutation) {
            Auth::logout();
            $this->call($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertRedirect(route('login.show'));

            $this->actingAs($customer)
                ->call($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertForbidden();

            $this->actingAs($lockedAdmin)
                ->call($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertForbidden();
        }

        $this->actingAs($admin);
        foreach ($mutations as $mutation) {
            $this->call($mutation['method'], $mutation['url'], $mutation['payload'])->assertRedirect();
        }

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'changed_by' => $admin->id,
            'actor_type' => 'admin',
            'from_status' => 'preparing',
            'to_status' => 'awaiting_shipment',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $cancelOrder->id,
            'status' => 'cancelled',
            'cancelled_by' => 'admin',
            'cancel_reason' => 'Khách yêu cầu hủy',
        ]);
        $this->assertSame('approved', $returnRequest->fresh()->status);
        $this->assertSame('admin', $targetCustomer->fresh()->role);
    }

    public function test_admin_order_list_and_detail_stay_within_query_budgets(): void
    {
        $admin = $this->createUser('admin', true);
        $order = $this->createOrder($this->createUser('customer', true));

        $this->actingAs($admin);
        $this->assertMaxQueries(8, fn () => $this->get(route('admin.orders.index'))->assertOk());
        $this->assertMaxQueries(12, fn () => $this->get(route('admin.orders.show', $order))->assertOk());
    }

    public function test_admin_cancellation_requires_a_reason_and_status_flow_rejects_skipped_steps(): void
    {
        $admin = $this->createUser('admin', true);
        $order = $this->createOrder($this->createUser('customer', true));

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.cancel', $order), ['reason' => '   '])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => 'delivered'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('status');

        $this->assertSame('preparing', $order->fresh()->status);
        $this->assertDatabaseMissing('order_status_histories', ['order_id' => $order->id]);
    }

    public function test_admin_is_denied_when_its_role_lacks_the_required_permission(): void
    {
        $admin = $this->createUser('admin', true);
        $role = Role::query()->where('name', 'admin')->firstOrFail();
        $permission = Permission::query()->where('code', 'reports.view')->firstOrFail();
        $role->permissions()->detach($permission->id);

        $this->actingAs($admin)
            ->get(route('admin.reports.revenue'))
            ->assertForbidden();
    }

    private function createUser(string $role, bool $isActive): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function createOrder(User $customer): Order
    {
        $category = Category::query()->create([
            'name' => 'Admin RBAC '.bin2hex(random_bytes(3)),
            'slug' => 'admin-rbac-'.bin2hex(random_bytes(4)),
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'ADMIN-RBAC-'.strtoupper(bin2hex(random_bytes(4))),
            'name' => 'Ghế RBAC',
            'slug' => 'ghe-rbac-'.bin2hex(random_bytes(4)),
            'price' => 500000,
            'stock' => 5,
            'is_active' => true,
        ]);
        $order = Order::query()->create([
            'order_code' => 'ORD-RBAC-'.strtoupper(bin2hex(random_bytes(4))),
            'user_id' => $customer->id,
            'recipient_name' => 'Khách RBAC',
            'phone' => '0901234567',
            'address' => 'Địa chỉ kiểm thử',
            'subtotal' => 500000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 500000,
            'status' => 'preparing',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 500000,
            'line_total' => 500000,
        ]);

        return $order;
    }

    private function createReturn(Order $order): ReturnRequest
    {
        $item = $order->items()->firstOrFail();
        $returnRequest = ReturnRequest::query()->create([
            'return_code' => 'RTN-RBAC-'.strtoupper(bin2hex(random_bytes(4))),
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'return_type' => 'exchange',
            'status' => 'requested',
            'reason' => 'Kiểm tra quyền admin',
            'requested_at' => now(),
        ]);
        ReturnRequestItem::query()->create([
            'return_request_id' => $returnRequest->id,
            'order_item_id' => $item->id,
            'quantity' => 1,
        ]);

        return $returnRequest;
    }
}
