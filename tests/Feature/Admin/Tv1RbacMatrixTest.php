<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class Tv1RbacMatrixTest extends TestCase
{
    use DatabaseTransactions;

    public function test_complete_tv1_rbac_matrix_across_guest_customer_locked_admin_and_active_admin(): void
    {
        $customer = $this->createActor('customer', true, 'matrix-customer@example.com');
        $lockedAdmin = $this->createActor('admin', false, 'matrix-locked-admin@example.com');
        $activeAdmin = $this->createActor('admin', true, 'matrix-active-admin@example.com');

        $category = Category::create([
            'name' => 'Danh Mục Ma Trận RBAC',
            'slug' => 'danh-muc-ma-tran-rbac',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $deletableCategory = Category::create([
            'name' => 'Danh Mục Trống RBAC',
            'slug' => 'danh-muc-trong-rbac',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'RBAC-PROD-01',
            'name' => 'Sản Phẩm Ma Trận RBAC',
            'slug' => 'san-pham-ma-tran-rbac',
            'price' => 12000000,
            'discount_percent' => 0,
            'stock' => 5,
            'is_active' => true,
        ]);

        $coupon = Coupon::create([
            'code' => 'RBAC10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        // 1. Public Storefront endpoints allow Guest, Customer, and Active Admin
        $publicGetUrls = [
            route('home'),
            route('catalog.index'),
            route('catalog.search', ['q' => 'RBAC']),
            route('catalog.suggestions', ['q' => 'RBAC']),
            route('product.detail', $product->slug),
            route('about'),
            route('contact'),
            route('policy.terms'),
            route('policy.returns'),
        ];

        foreach ($publicGetUrls as $url) {
            Auth::logout();
            $this->flushSession();
            $this->get($url)->assertOk();
            $this->flushSession();
            $this->actingAs($customer)->get($url)->assertOk();
            $this->flushSession();
            $this->actingAs($activeAdmin)->get($url)->assertOk();
        }

        // 2. Admin GET endpoints: Guest -> 302 login, Customer -> 403, Locked Admin -> 403, Active Admin -> 200/302
        $adminGetEndpoints = [
            ['url' => route('admin.index'), 'admin_status' => 302],
            ['url' => route('admin.dashboard'), 'admin_status' => 200],
            ['url' => route('admin.reports.revenue'), 'admin_status' => 200],
            ['url' => route('admin.reports.revenue.export'), 'admin_status' => 200],
            ['url' => route('admin.categories.index'), 'admin_status' => 200],
            ['url' => route('admin.categories.edit', $category), 'admin_status' => 200],
            ['url' => route('admin.products.index'), 'admin_status' => 200],
            ['url' => route('admin.products.create'), 'admin_status' => 200],
            ['url' => route('admin.products.edit', $product), 'admin_status' => 200],
            ['url' => route('admin.vouchers.index'), 'admin_status' => 200],
            ['url' => route('admin.vouchers.edit', $coupon), 'admin_status' => 200],
        ];

        foreach ($adminGetEndpoints as $endpoint) {
            Auth::logout();
            $this->flushSession();
            $this->get($endpoint['url'])->assertRedirect(route('login.show'));

            $this->flushSession();
            $this->actingAs($customer)->get($endpoint['url'])->assertForbidden();
            $this->flushSession();
            $this->actingAs($lockedAdmin)->get($endpoint['url'])->assertForbidden();
            $this->flushSession();
            $this->actingAs($activeAdmin)->get($endpoint['url'])->assertStatus($endpoint['admin_status']);
        }

        // 3. Admin Mutation endpoints (POST/PUT/DELETE): Guest -> 302 login, Customer -> 403, Locked Admin -> 403, Active Admin -> 302 PRG
        $adminMutations = [
            [
                'method' => 'POST',
                'url' => route('admin.categories.store'),
                'payload' => ['name' => 'Danh Mục Mới RBAC', 'is_active' => 1],
            ],
            [
                'method' => 'PUT',
                'url' => route('admin.categories.update', $category),
                'payload' => ['name' => 'Danh Mục Ma Trận RBAC Đã Sửa', 'slug' => $category->slug, 'is_active' => 1],
            ],
            [
                'method' => 'POST',
                'url' => route('admin.products.store'),
                'payload' => [
                    'category_id' => $category->id,
                    'sku' => 'RBAC-PROD-02',
                    'name' => 'Sản Phẩm Mới RBAC',
                    'price' => 8000000,
                    'stock' => 3,
                    'is_active' => 1,
                ],
            ],
            [
                'method' => 'PUT',
                'url' => route('admin.products.update', $product),
                'payload' => [
                    'category_id' => $category->id,
                    'sku' => 'RBAC-PROD-01',
                    'name' => 'Sản Phẩm Ma Trận RBAC Đã Sửa',
                    'slug' => $product->slug,
                    'price' => 12500000,
                    'stock' => 6,
                    'is_active' => 1,
                ],
            ],
            [
                'method' => 'POST',
                'url' => route('admin.vouchers.store'),
                'payload' => [
                    'code' => 'RBACNEW15',
                    'discount_type' => 'percent',
                    'discount_value' => 15,
                    'min_order_amount' => 0,
                    'is_active' => 1,
                ],
            ],
            [
                'method' => 'PUT',
                'url' => route('admin.vouchers.update', $coupon),
                'payload' => [
                    'code' => 'RBAC10',
                    'discount_type' => 'percent',
                    'discount_value' => 12,
                    'min_order_amount' => 0,
                    'is_active' => 1,
                ],
            ],
            [
                'method' => 'DELETE',
                'url' => route('admin.categories.destroy', $deletableCategory),
                'payload' => [],
            ],
            [
                'method' => 'DELETE',
                'url' => route('admin.products.destroy', $product),
                'payload' => [],
            ],
            [
                'method' => 'DELETE',
                'url' => route('admin.vouchers.destroy', $coupon),
                'payload' => [],
            ],
        ];

        foreach ($adminMutations as $mutation) {
            Auth::logout();
            $this->flushSession();
            $this->jsonOrFormCall($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertRedirect(route('login.show'));

            $this->flushSession();
            $this->actingAs($customer);
            $this->jsonOrFormCall($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertForbidden();

            $this->flushSession();
            $this->actingAs($lockedAdmin);
            $this->jsonOrFormCall($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertForbidden();
        }

        // Finally verify Active Admin succeeds on every mutation
        $this->flushSession();
        $this->actingAs($activeAdmin);
        foreach ($adminMutations as $mutation) {
            $this->jsonOrFormCall($mutation['method'], $mutation['url'], $mutation['payload'])
                ->assertStatus(302);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function jsonOrFormCall(string $method, string $url, array $payload)
    {
        return match ($method) {
            'POST' => $this->post($url, $payload),
            'PUT' => $this->put($url, $payload),
            'DELETE' => $this->delete($url, $payload),
            default => $this->get($url),
        };
    }

    private function createActor(string $role, bool $isActive, string $email): User
    {
        return User::create([
            'name' => 'Actor '.$role,
            'email' => $email,
            'phone' => '0933444555',
            'password' => 'password123',
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }
}
