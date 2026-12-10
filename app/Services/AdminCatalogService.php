<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductStockMovement;
use App\Models\User;
use App\Support\CacheKeys;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Throwable;

class AdminCatalogService
{
    public function createCategory(array $validated, User $admin): Category
    {
        $slug = $this->resolveUniqueCategorySlug(
            (string) ($validated['slug'] ?? ''),
            (string) $validated['name']
        );

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'image' => $validated['image'] ?? 'fa-couch',
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->flushStorefrontCache();

        Log::info('Admin created category.', [
            'admin_id' => $admin->id,
            'category_id' => $category->id,
            'slug' => $category->slug,
        ]);

        return $category;
    }

    public function updateCategory(Category $category, array $validated, User $admin): Category
    {
        $slug = $this->resolveUniqueCategorySlug(
            (string) ($validated['slug'] ?? $category->slug),
            (string) $validated['name'],
            $category->id
        );

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'image' => $validated['image'] ?? $category->image ?? 'fa-couch',
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->flushStorefrontCache();

        Log::info('Admin updated category.', [
            'admin_id' => $admin->id,
            'category_id' => $category->id,
            'slug' => $category->slug,
        ]);

        return $category;
    }

    public function deleteCategory(Category $category, User $admin): void
    {
        if ($category->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Không thể xóa danh mục đang chứa sản phẩm.',
            ]);
        }

        $categoryId = $category->id;
        $slug = $category->slug;
        $category->delete();

        $this->flushStorefrontCache();

        Log::info('Admin deleted empty category.', [
            'admin_id' => $admin->id,
            'category_id' => $categoryId,
            'slug' => $slug,
        ]);
    }

    /**
     * @param  list<UploadedFile>  $uploadedImages
     */
    public function createProduct(array $validated, array $uploadedImages, User $admin): Product
    {
        $newlyStoredFiles = $this->persistUploadedImages($uploadedImages);

        try {
            $product = DB::transaction(function () use ($validated, $newlyStoredFiles, $admin): Product {
                $slug = $this->resolveUniqueProductSlug(
                    (string) ($validated['slug'] ?? ''),
                    (string) $validated['name']
                );

                $created = Product::create([
                    'category_id' => (int) $validated['category_id'],
                    'sku' => (string) $validated['sku'],
                    'name' => (string) $validated['name'],
                    'slug' => $slug,
                    'description' => $validated['description'] ?? null,
                    'price' => $validated['price'],
                    'discount_percent' => (int) ($validated['discount_percent'] ?? 0),
                    'stock' => 0,
                    'material' => $validated['material'] ?? null,
                    'dimensions' => $validated['dimensions'] ?? null,
                    'color' => $validated['color'] ?? null,
                    'origin' => $validated['origin'] ?? null,
                    'warranty_period' => $validated['warranty_period'] ?? null,
                    'is_active' => (bool) ($validated['is_active'] ?? true),
                ]);

                $targetStock = (int) $validated['stock'];
                if ($targetStock > 0) {
                    $this->adjustProductStockInTransaction(
                        $created,
                        $targetStock,
                        $admin,
                        (string) ($validated['stock_note'] ?? 'Khởi tạo tồn kho ban đầu')
                    );
                }

                foreach ($newlyStoredFiles as $index => $storedFile) {
                    ProductImage::create([
                        'product_id' => $created->id,
                        'path' => $storedFile['public_path'],
                        'alt_text' => $created->name,
                        'sort_order' => $index + 1,
                        'is_primary' => $index === 0,
                    ]);
                }

                return $created->fresh(['category', 'images']);
            });
        } catch (Throwable $exception) {
            $this->deleteStoredDiskFiles(array_column($newlyStoredFiles, 'disk_path'));

            throw $exception;
        }

        $this->flushStorefrontCache();

        Log::info('Admin created product.', [
            'admin_id' => $admin->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'images_added' => count($newlyStoredFiles),
        ]);

        return $product;
    }

    /**
     * @param  list<UploadedFile>  $uploadedImages
     */
    public function updateProduct(Product $product, array $validated, array $uploadedImages, User $admin): Product
    {
        $newlyStoredFiles = $this->persistUploadedImages($uploadedImages);
        $oldDiskPathsToDelete = [];

        try {
            $updated = DB::transaction(function () use ($product, $validated, $newlyStoredFiles, $admin, &$oldDiskPathsToDelete): Product {
                $slug = $this->resolveUniqueProductSlug(
                    (string) ($validated['slug'] ?? $product->slug),
                    (string) $validated['name'],
                    $product->id
                );

                $product->update([
                    'category_id' => (int) $validated['category_id'],
                    'sku' => (string) $validated['sku'],
                    'name' => (string) $validated['name'],
                    'slug' => $slug,
                    'description' => $validated['description'] ?? null,
                    'price' => $validated['price'],
                    'discount_percent' => (int) ($validated['discount_percent'] ?? 0),
                    'material' => $validated['material'] ?? null,
                    'dimensions' => $validated['dimensions'] ?? null,
                    'color' => $validated['color'] ?? null,
                    'origin' => $validated['origin'] ?? null,
                    'warranty_period' => $validated['warranty_period'] ?? null,
                    'is_active' => (bool) ($validated['is_active'] ?? false),
                ]);

                $this->adjustProductStockInTransaction(
                    $product,
                    (int) $validated['stock'],
                    $admin,
                    (string) ($validated['stock_note'] ?? 'Điều chỉnh tồn kho từ trang quản trị')
                );

                $removeIds = array_values(array_unique(array_map('intval', $validated['remove_image_ids'] ?? [])));
                if ($removeIds !== []) {
                    $imagesToRemove = ProductImage::query()
                        ->where('product_id', $product->id)
                        ->whereIn('id', $removeIds)
                        ->get();

                    foreach ($imagesToRemove as $img) {
                        $diskPath = $this->extractPublicDiskPath((string) $img->path);
                        if ($diskPath !== null) {
                            $oldDiskPathsToDelete[] = $diskPath;
                        }
                        $img->forceDelete();
                    }
                }

                $maxSort = (int) ProductImage::query()
                    ->where('product_id', $product->id)
                    ->max('sort_order');

                foreach ($newlyStoredFiles as $index => $storedFile) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path' => $storedFile['public_path'],
                        'alt_text' => $product->name,
                        'sort_order' => $maxSort + $index + 1,
                        'is_primary' => false,
                    ]);
                }

                $this->normalizePrimaryImage(
                    $product->id,
                    isset($validated['primary_image_id']) ? (int) $validated['primary_image_id'] : null
                );

                return $product->fresh(['category', 'images']);
            });
        } catch (Throwable $exception) {
            $this->deleteStoredDiskFiles(array_column($newlyStoredFiles, 'disk_path'));

            throw $exception;
        }

        if ($oldDiskPathsToDelete !== []) {
            $this->deleteStoredDiskFiles($oldDiskPathsToDelete);
        }

        $this->flushStorefrontCache();

        Log::info('Admin updated product.', [
            'admin_id' => $admin->id,
            'product_id' => $updated->id,
            'sku' => $updated->sku,
            'images_added' => count($newlyStoredFiles),
            'images_removed' => count($oldDiskPathsToDelete),
        ]);

        return $updated;
    }

    /**
     * Never hard-delete a product that already has order history: mark inactive
     * if referenced in `order_items`, otherwise soft-delete via SoftDeletes.
     *
     * @return 'deactivated'|'soft_deleted'
     */
    public function deleteProduct(Product $product, User $admin): string
    {
        $hasOrderHistory = $product->orderItems()->exists();

        if ($hasOrderHistory) {
            $product->update(['is_active' => false]);
            $mode = 'deactivated';
        } else {
            $product->update(['is_active' => false]);
            $product->delete();
            $mode = 'soft_deleted';
        }

        $this->flushStorefrontCache();

        Log::info('Admin removed product from active catalog.', [
            'admin_id' => $admin->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'mode' => $mode,
        ]);

        return $mode;
    }

    /**
     * Stock boundary adapter: delegates to TV2's `StockService::adjustByAdmin`
     * when available; otherwise locks the product row with `lockForUpdate()`
     * and records an `admin_adjustment` row in `product_stock_movements`.
     */
    private function adjustProductStockInTransaction(Product $product, int $targetStock, User $admin, string $note): void
    {
        $cleanNote = trim($note) !== '' ? mb_substr(trim($note), 0, 255) : 'Điều chỉnh tồn kho quản trị';

        if (class_exists('App\\Services\\StockService')) {
            $stockService = app('App\\Services\\StockService');
            if (method_exists($stockService, 'adjustByAdmin')) {
                $lockedCurrent = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $delta = $targetStock - (int) $lockedCurrent->stock;
                if ($delta === 0) {
                    return;
                }

                $reflection = new ReflectionMethod($stockService, 'adjustByAdmin');
                $firstParamType = $reflection->getParameters()[0]?->getType()?->getName() ?? '';
                if ($firstParamType === Product::class) {
                    $stockService->adjustByAdmin($lockedCurrent, $delta, $admin, $cleanNote);
                } else {
                    $stockService->adjustByAdmin((int) $lockedCurrent->id, $delta, $admin, $cleanNote);
                }

                return;
            }
        }

        $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
        $previousStock = (int) $locked->stock;
        $delta = $targetStock - $previousStock;

        if ($delta === 0) {
            return;
        }

        $locked->stock = $targetStock;
        $locked->save();

        ProductStockMovement::create([
            'product_id' => $locked->id,
            'movement_type' => 'admin_adjustment',
            'direction' => $delta > 0 ? 'in' : 'out',
            'quantity' => abs($delta),
            'actor_user_id' => $admin->id,
            'note' => $cleanNote,
            'created_at' => now(),
        ]);

        Log::info('Admin adjusted product stock.', [
            'admin_id' => $admin->id,
            'product_id' => $locked->id,
            'sku' => $locked->sku,
            'previous_stock' => $previousStock,
            'new_stock' => $targetStock,
            'delta' => $delta,
        ]);
    }

    /**
     * Write uploaded images to public storage BEFORE opening the DB transaction,
     * re-encoding via GD when supported to strip EXIF metadata.
     *
     * @param  list<UploadedFile>  $uploadedImages
     * @return list<array{disk_path: string, public_path: string}>
     */
    private function persistUploadedImages(array $uploadedImages): array
    {
        $stored = [];

        try {
            foreach ($uploadedImages as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $mime = strtolower((string) $file->getMimeType());
                $ext = match ($mime) {
                    'image/jpeg', 'image/jpg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => throw ValidationException::withMessages([
                        'images' => 'Định dạng tệp ảnh không được hỗ trợ (chỉ chấp nhận JPG, PNG, WebP).',
                    ]),
                };

                $diskPath = 'products/'.Str::uuid()->toString().'.'.$ext;
                $binary = $this->reencodeWithoutExif($file->getRealPath() ?: $file->pathname(), $mime) ?? $file->get();

                Storage::disk('public')->put($diskPath, $binary);

                $stored[] = [
                    'disk_path' => $diskPath,
                    'public_path' => 'storage/'.$diskPath,
                ];
            }
        } catch (Throwable $exception) {
            $this->deleteStoredDiskFiles(array_column($stored, 'disk_path'));

            throw $exception;
        }

        return $stored;
    }

    private function reencodeWithoutExif(string $sourcePath, string $mime): ?string
    {
        if (! is_file($sourcePath)) {
            return null;
        }

        $image = match ($mime) {
            'image/jpeg', 'image/jpg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($sourcePath) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($sourcePath) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if ($image === false) {
            return null;
        }

        if (in_array($mime, ['image/png', 'image/webp'], true)) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();
        $encoded = match ($mime) {
            'image/jpeg', 'image/jpg' => function_exists('imagejpeg') && imagejpeg($image, null, 88),
            'image/png' => function_exists('imagepng') && imagepng($image, null, 6),
            'image/webp' => function_exists('imagewebp') && imagewebp($image, null, 86),
            default => false,
        };
        $buffer = ob_get_clean();
        imagedestroy($image);

        return ($encoded && is_string($buffer) && $buffer !== '') ? $buffer : null;
    }

    private function normalizePrimaryImage(int $productId, ?int $preferredImageId): void
    {
        $images = ProductImage::query()
            ->where('product_id', $productId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($images->isEmpty()) {
            return;
        }

        $primaryTarget = ($preferredImageId !== null ? $images->firstWhere('id', $preferredImageId) : null)
            ?? $images->firstWhere('is_primary', true)
            ?? $images->first();

        foreach ($images as $img) {
            $shouldBePrimary = $img->id === $primaryTarget->id;
            if ((bool) $img->is_primary !== $shouldBePrimary) {
                $img->update(['is_primary' => $shouldBePrimary]);
            }
        }
    }

    private function extractPublicDiskPath(string $storedPath): ?string
    {
        if (str_starts_with($storedPath, 'storage/products/')) {
            return substr($storedPath, strlen('storage/'));
        }

        if (str_starts_with($storedPath, 'products/')) {
            return $storedPath;
        }

        return null;
    }

    /**
     * @param  list<string>  $diskPaths
     */
    private function deleteStoredDiskFiles(array $diskPaths): void
    {
        if ($diskPaths !== []) {
            Storage::disk('public')->delete($diskPaths);
        }
    }

    private function resolveUniqueCategorySlug(string $requestedSlug, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($requestedSlug !== '' ? $requestedSlug : $name) ?: 'danh-muc';
        $base = mb_substr($base, 0, 170);
        $candidate = $base;
        $suffix = 2;

        while (
            Category::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, static fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function resolveUniqueProductSlug(string $requestedSlug, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($requestedSlug !== '' ? $requestedSlug : $name) ?: 'san-pham';
        $base = mb_substr($base, 0, 240);
        $candidate = $base;
        $suffix = 2;

        while (
            Product::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, static fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function flushStorefrontCache(): void
    {
        Cache::deleteMultiple(CacheKeys::storefrontKeys());
    }
}
