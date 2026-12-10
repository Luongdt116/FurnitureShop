<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\User;
use App\Support\CacheKeys;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class StorefrontModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_home_page_respects_query_budget_and_caches_blocks(): void
    {
        $category = Category::create([
            'name' => 'Sofa Bắc Âu',
            'slug' => 'sofa-bac-au-test',
            'image' => 'fa-couch',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $activeProduct = Product::create([
            'category_id' => $category->id,
            'sku' => 'SF-HOME-01',
            'name' => 'Sofa Gỗ Sồi Oslo',
            'slug' => 'sofa-go-soi-oslo-test',
            'price' => 18500000,
            'discount_percent' => 15,
            'stock' => 5,
            'material' => 'Gỗ sồi Bắc Mỹ',
            'dimensions' => '210 x 90 x 82 cm',
            'is_active' => true,
        ]);

        ProductImage::create([
            'product_id' => $activeProduct->id,
            'path' => 'images/sofa-oslo.jpg',
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        $inactiveProduct = Product::create([
            'category_id' => $category->id,
            'sku' => 'SF-HIDDEN-01',
            'name' => 'Sofa Ngừng Kinh Doanh',
            'slug' => 'sofa-ngung-kinh-doanh-test',
            'price' => 12000000,
            'discount_percent' => 20,
            'stock' => 3,
            'is_active' => false,
        ]);

        $coldResponse = $this->assertMaxQueries(8, fn () => $this->get(route('home')));
        $coldResponse->assertOk();
        $coldResponse->assertSee('Sofa Gỗ Sồi Oslo');
        $coldResponse->assertDontSee($inactiveProduct->name);

        $this->assertTrue(Cache::has(CacheKeys::categoriesMenu()));
        $this->assertTrue(Cache::has(CacheKeys::homeBestSellers()));
        $this->assertTrue(Cache::has(CacheKeys::homeFlashSales()));

        // Warm cache executes 0 catalog/product queries (only 1 cart-snapshot middleware query).
        $warmResponse = $this->assertMaxQueries(1, fn () => $this->get(route('home')));
        $warmResponse->assertOk();
    }

    public function test_catalog_filters_validates_price_range_and_whitelists_sort_and_per_page(): void
    {
        $category = Category::create([
            'name' => 'Bàn Ăn Japandi',
            'slug' => 'ban-an-japandi-test',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'sku' => 'BA-LOW-01',
            'name' => 'Bàn Ăn Gỗ Sồi Nhỏ',
            'slug' => 'ban-an-go-soi-nho-test',
            'price' => 8500000,
            'discount_percent' => 0,
            'stock' => 4,
            'material' => 'Gỗ sồi trắng',
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'sku' => 'BA-HIGH-02',
            'name' => 'Bàn Ăn Gỗ Óc Chó Lớn',
            'slug' => 'ban-an-go-oc-cho-lon-test',
            'price' => 26000000,
            'discount_percent' => 10,
            'stock' => 2,
            'material' => 'Gỗ óc chó FAS',
            'is_active' => true,
        ]);

        $invalidRange = $this->from(route('catalog.index'))->get(route('catalog.index', [
            'min_price' => 20000000,
            'max_price' => 10000000,
        ]));
        $invalidRange->assertRedirect(route('catalog.index'));
        $invalidRange->assertSessionHasErrors('max_price');

        $filtered = $this->assertMaxQueries(8, fn () => $this->get(route('catalog.index', [
            'category' => 'ban-an-japandi-test',
            'material' => 'sồi',
            'min_price' => 5000000,
            'max_price' => 15000000,
            'sort' => 'invalid_sql_sort',
            'per_page' => 999,
        ])));

        $filtered->assertOk();
        $filtered->assertSee('Bàn Ăn Gỗ Sồi Nhỏ');
        $filtered->assertDontSee('Bàn Ăn Gỗ Óc Chó Lớn');
    }

    public function test_search_and_suggestions_escape_like_wildcards_and_preserve_json_contract(): void
    {
        $category = Category::create([
            'name' => 'Ghế Lounge',
            'slug' => 'ghe-lounge-test',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'sku' => 'GH-100PCT',
            'name' => 'Ghế 100% Da_Bò Ý',
            'slug' => 'ghe-100-da-bo-y-test',
            'price' => 11900000,
            'discount_percent' => 5,
            'stock' => 7,
            'material' => 'Da bò thật',
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'sku' => 'GH-NORMAL',
            'name' => 'Ghế Nỉ Thường',
            'slug' => 'ghe-ni-thuong-test',
            'price' => 4500000,
            'discount_percent' => 0,
            'stock' => 10,
            'material' => 'Vải nỉ',
            'is_active' => true,
        ]);

        $wildcardOnly = $this->assertMaxQueries(4, fn () => $this->getJson(route('catalog.suggestions', [
            'q' => '%%%',
        ])));
        $wildcardOnly->assertOk()->assertExactJson([]);

        $exactWildcardMatch = $this->assertMaxQueries(4, fn () => $this->getJson(route('catalog.suggestions', [
            'q' => '100% Da_Bò',
        ])));
        $exactWildcardMatch->assertOk()
            ->assertJsonCount(1)
            ->assertJsonStructure([
                '*' => ['id', 'name', 'sku', 'price', 'image', 'url'],
            ])
            ->assertJsonPath('0.sku', 'GH-100PCT');

        $emptyShort = $this->getJson(route('catalog.suggestions', ['q' => 'a']));
        $emptyShort->assertOk()->assertExactJson([]);
    }

    public function test_product_detail_hides_inactive_product_reads_live_stock_and_respects_query_budget(): void
    {
        $category = Category::create([
            'name' => 'Giường Ngủ',
            'slug' => 'giuong-ngu-test',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'GN-DETAIL-01',
            'name' => 'Giường Ngủ Gỗ Sồi King',
            'slug' => 'giuong-ngu-go-soi-king-test',
            'description' => 'Khung gỗ sồi tự nhiên chuẩn Bắc Âu.',
            'price' => 17500000,
            'discount_percent' => 10,
            'stock' => 9,
            'material' => 'Gỗ sồi Bắc Mỹ',
            'dimensions' => '180 x 200 cm',
            'color' => 'Tự nhiên, Hạt dẻ',
            'origin' => 'Việt Nam xuất khẩu',
            'warranty_period' => '5 năm',
            'is_active' => true,
        ]);

        $related = Product::create([
            'category_id' => $category->id,
            'sku' => 'GN-REL-02',
            'name' => 'Tủ Đầu Giường Đồng Bộ',
            'slug' => 'tu-dau-giuong-dong-bo-test',
            'price' => 3900000,
            'discount_percent' => 0,
            'stock' => 12,
            'is_active' => true,
        ]);

        $hidden = Product::create([
            'category_id' => $category->id,
            'sku' => 'GN-HIDDEN-03',
            'name' => 'Giường Đã Ẩn',
            'slug' => 'giuong-da-an-test',
            'price' => 15000000,
            'discount_percent' => 0,
            'stock' => 5,
            'is_active' => false,
        ]);

        $buyer = User::create([
            'name' => 'Lê Minh Tuấn',
            'email' => 'buyer-detail-test@example.com',
            'phone' => '0912345679',
            'password' => 'password123',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_code' => 'ORD-DETAIL-01',
            'user_id' => $buyer->id,
            'recipient_name' => 'Lê Minh Tuấn',
            'phone' => '0912345679',
            'address' => 'Quận 1, TP.HCM',
            'subtotal' => 17500000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 17500000,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 17500000,
            'line_total' => 17500000,
        ]);

        Review::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Giường rất chắc chắn và hoàn thiện tỉ mỉ.',
            'status' => 'published',
        ]);

        $this->get(route('product.detail', $hidden->slug))->assertNotFound();

        $detailResponse = $this->assertMaxQueries(12, fn () => $this->get(route('product.detail', $product->slug)));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Còn 9 sản phẩm');
        $detailResponse->assertSee('Lê Minh Tuấn');
        $detailResponse->assertSee($related->name);

        Product::query()->whereKey($product->id)->update(['stock' => 2]);

        $updatedStockResponse = $this->get(route('product.detail', $product->slug));
        $updatedStockResponse->assertOk();
        $updatedStockResponse->assertSee('Còn 2 sản phẩm');
    }
}
