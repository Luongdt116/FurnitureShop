<?php

namespace Tests\Support;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesTv2Fixtures
{
    protected function tv2User(string $role = 'customer', bool $active = true): User
    {
        return User::query()->create([
            'name' => 'TV2 Test User',
            'email' => Str::uuid().'@example.test',
            'phone' => '0912345678',
            'password' => 'password123',
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    protected function tv2Product(int $stock = 10, string $price = '2000000.00', int $discount = 0): Product
    {
        $token = Str::lower(Str::random(10));
        $category = Category::query()->create([
            'name' => 'TV2 Test Category '.$token,
            'slug' => 'tv2-test-category-'.$token,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'TV2-'.$token,
            'name' => 'Ghế thử TV2 '.$token,
            'slug' => 'tv2-product-'.$token,
            'price' => $price,
            'discount_percent' => $discount,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    protected function tv2Cart(User $user, Product $product, int $quantity = 1): Cart
    {
        return Cart::query()->create([
            'user_id' => $user->id,
            'session_id' => null,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'selected' => true,
        ]);
    }

    /** @return array<string, mixed> */
    protected function tv2Shipping(string $paymentMethod = 'cod', ?string $key = null): array
    {
        return [
            'idempotency_key' => $key ?? (string) Str::uuid(),
            'recipient_name' => 'Nguyễn Khách Hàng',
            'phone' => '0912345678',
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận 1',
            'ward' => 'Phường Bến Nghé',
            'address_line' => '1 Đường Test',
            'note' => 'Giao giờ hành chính',
            'payment_method' => $paymentMethod,
        ];
    }
}
