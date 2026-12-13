<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\User;
use App\Services\CouponService;
use App\Support\CacheKeys;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminCatalogAndCouponTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_admin_catalog_and_voucher_endpoints_enforce_rbac(): void
    {
        $customer = $this->makeUser('customer', true, 'cust-cat-rbac@example.com');
        $lockedAdmin = $this->makeUser('admin', false, 'locked-cat-rbac@example.com');
        $admin = $this->makeUser('admin', true, 'active-cat-rbac@example.com');

        $routes = [
            'admin.categories.index',
            'admin.products.index',
            'admin.products.create',
            'admin.vouchers.index',
        ];

        foreach ($routes as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login.show'));
        }

        $this->flushSession();
        foreach ($routes as $routeName) {
            $this->actingAs($customer)->get(route($routeName))->assertForbidden();
        }

        $this->flushSession();
        foreach ($routes as $routeName) {
            $this->actingAs($lockedAdmin)->get(route($routeName))->assertForbidden();
        }

        $this->flushSession();
        foreach ($routes as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }
    }

    public function test_category_crud_generates_unique_slugs_flushes_cache_and_blocks_non_empty_delete(): void
    {
        $admin = $this->makeUser('admin', true, 'admin-cat-crud@example.com');
        Cache::put(CacheKeys::categoriesMenu(), collect(['cached']), 600);

        $createResp = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Phòng Trà Japandi',
            'slug' => '',
            'image' => 'fa-mug-hot',
            'sort_order' => 10,
            'is_active' => 1,
        ]);

        $createResp->assertRedirect(route('admin.categories.index'));
        $this->assertFalse(Cache::has(CacheKeys::categoriesMenu()));

        $firstCategory = Category::query()->where('name', 'Phòng Trà Japandi')->firstOrFail();
        $this->assertSame('phong-tra-japandi', $firstCategory->slug);

        // Duplicate name without explicit slug receives automatic `-2` suffix
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Phòng Trà Japandi',
            'slug' => '',
            'sort_order' => 11,
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $secondCategory = Category::query()->where('slug', 'phong-tra-japandi-2')->firstOrFail();

        Product::create([
            'category_id' => $firstCategory->id,
            'sku' => 'PT-JAP-01',
            'name' => 'Bàn Trà Thấp Kyoto',
            'slug' => 'ban-tra-thap-kyoto',
            'price' => 4200000,
            'discount_percent' => 0,
            'stock' => 3,
            'is_active' => true,
        ]);

        // Non-empty category cannot be deleted
        $blockedDelete = $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $firstCategory));
        $blockedDelete->assertRedirect(route('admin.categories.index'));
        $blockedDelete->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $firstCategory->id, 'deleted_at' => null]);

        // Empty category can be soft-deleted
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $secondCategory))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertSoftDeleted('categories', ['id' => $secondCategory->id]);
    }

    public function test_product_crud_handles_multi_images_rejects_svg_records_stock_movements_and_protects_ordered_products(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin', true, 'admin-prod-crud@example.com');
        $buyer = $this->makeUser('customer', true, 'buyer-prod-crud@example.com');

        $category = Category::create([
            'name' => 'Bàn Làm Việc',
            'slug' => 'ban-lam-viec-crud',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Reject SVG and fake image uploads
        $svgFile = UploadedFile::fake()->create('malicious.svg', 12, 'image/svg+xml');
        $svgAttempt = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'sku' => 'BLV-SVG-01',
                'name' => 'Bàn Thử SVG',
                'price' => 5000000,
                'stock' => 5,
                'images' => [$svgFile],
            ]);
        $svgAttempt->assertRedirect(route('admin.products.create'));
        $svgAttempt->assertSessionHasErrors('images.0');

        $fakeJpg = UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "not-an-image";');
        $fakeAttempt = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'sku' => 'BLV-FAKE-01',
                'name' => 'Bàn Thử Ảnh Giả',
                'price' => 5000000,
                'stock' => 5,
                'images' => [$fakeJpg],
            ]);
        $fakeAttempt->assertRedirect(route('admin.products.create'));
        $fakeAttempt->assertSessionHasErrors('images.0');

        // Valid creation with 2 real 64x64 PNG images and initial stock = 8
        $img1 = $this->makeValidPngUpload('desk-main.png', 64, 64);
        $img2 = $this->makeValidPngUpload('desk-side.png', 64, 64);

        $storeResp = $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'sku' => 'blv-oak-99',
            'name' => 'Bàn Gỗ Sồi Bắc Âu',
            'price' => 9800000,
            'discount_percent' => 10,
            'stock' => 8,
            'stock_note' => 'Nhập kho lô đầu',
            'material' => 'Gỗ sồi',
            'is_active' => 1,
            'images' => [$img1, $img2],
        ]);

        $storeResp->assertRedirect(route('admin.products.index'));

        $product = Product::query()->with('images')->where('sku', 'BLV-OAK-99')->firstOrFail();
        $this->assertSame(8, $product->stock);
        $this->assertCount(2, $product->images);

        $firstImage = $product->images->first();
        $firstDiskPath = Str::after($firstImage->path, 'storage/');
        Storage::disk('public')->assertExists($firstDiskPath);

        $inMovement = ProductStockMovement::query()
            ->where('product_id', $product->id)
            ->where('movement_type', 'admin_adjustment')
            ->where('direction', 'in')
            ->first();
        $this->assertNotNull($inMovement);
        $this->assertSame(8, $inMovement->quantity);

        // Update stock down from 8 to 5 and remove first image
        $updateResp = $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'sku' => 'BLV-OAK-99',
            'name' => 'Bàn Gỗ Sồi Bắc Âu V2',
            'slug' => $product->slug,
            'price' => 9500000,
            'discount_percent' => 5,
            'stock' => 5,
            'stock_note' => 'Kiểm kê hao hụt',
            'is_active' => 1,
            'remove_image_ids' => [$firstImage->id],
        ]);
        $updateResp->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame(5, $product->stock);
        Storage::disk('public')->assertMissing($firstDiskPath);

        $outMovement = ProductStockMovement::query()
            ->where('product_id', $product->id)
            ->where('movement_type', 'admin_adjustment')
            ->where('direction', 'out')
            ->first();
        $this->assertNotNull($outMovement);
        $this->assertSame(3, $outMovement->quantity);

        // Attach an order item -> delete must deactivate instead of deleting row
        $order = Order::create([
            'order_code' => 'ORD-PROD-LOCK',
            'user_id' => $buyer->id,
            'recipient_name' => 'Khách Mua Bàn',
            'phone' => '0911222333',
            'address' => 'Quận 1, TP.HCM',
            'subtotal' => 9500000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total' => 9500000,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 9500000,
            'line_total' => 9500000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => 0,
            'deleted_at' => null,
        ]);
    }

    public function test_coupon_crud_and_coupon_service_validation_and_locked_redemption(): void
    {
        $admin = $this->makeUser('admin', true, 'admin-coupon-crud@example.com');

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'code' => '  aura20  ',
            'description' => 'Giảm 20% tối đa 500k cho đơn từ 2 triệu',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'max_discount' => 500000,
            'min_order_amount' => 2000000,
            'starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'usage_limit' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('admin.vouchers.index'));

        $coupon = Coupon::query()->where('code', 'AURA20')->firstOrFail();
        $service = app(CouponService::class);

        // Below minimum order amount fails
        try {
            $service->validateAndCalculate('aura20', 1500000);
            $this->fail('Expected ValidationException for subtotal below min_order_amount.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Valid calculation caps 20% of 4,000,000 (800,000) to max_discount = 500,000 without incrementing used_count
        $preview = $service->validateAndCalculate('aura20', 4000000);
        $this->assertEquals(500000.0, $preview['discount_amount']);
        $this->assertEquals(3500000.0, $preview['final_subtotal']);
        $this->assertSame(0, $coupon->fresh()->used_count);

        // Redeem inside transaction locks row and increments used_count to 1
        $redeemed = DB::transaction(fn () => $service->redeemInTransaction('aura20', 4000000));
        $this->assertEquals(500000.0, $redeemed['discount_amount']);
        $this->assertSame(1, $coupon->fresh()->used_count);

        // Exhausted usage_limit (1/1) rejects subsequent redemption
        try {
            DB::transaction(fn () => $service->redeemInTransaction($coupon->id, 4000000));
            $this->fail('Expected ValidationException when usage_limit is exhausted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Expired coupon rejected
        Coupon::create([
            'code' => 'EXPIRED50',
            'discount_type' => 'fixed',
            'discount_value' => 500000,
            'min_order_amount' => 0,
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        $service->validateAndCalculate('EXPIRED50', 3000000);
    }

    private function makeValidPngUpload(string $name, int $width = 64, int $height = 64): UploadedFile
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

    private function makeUser(string $role, bool $isActive, string $email): User
    {
        return User::create([
            'name' => 'Admin Test '.$role,
            'email' => $email,
            'phone' => '0988777666',
            'password' => 'password123',
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }
}
