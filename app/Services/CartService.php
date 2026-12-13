<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    private const GUEST_CART_RETENTION_DAYS = 30;

    public function visibleItems(?User $user, string $sessionId, ?string $pendingGuestSessionId = null): Collection
    {
        return $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)
            ->with(['product.images'])
            ->orderBy('id')
            ->get();
    }

    /** @return array{items: Collection<int, array<string, mixed>>, subtotal: string, subtotal_minor_units: int} */
    public function checkoutSummary(?User $user, string $sessionId, ?string $pendingGuestSessionId = null): array
    {
        $subtotalMinorUnits = 0;
        $items = $this->visibleItems($user, $sessionId, $pendingGuestSessionId)
            ->map(function (Cart $cartItem) use (&$subtotalMinorUnits): array {
                $product = $cartItem->product;
                $unitPriceMinorUnits = $product && $product->is_active
                    ? Money::finalProductUnitPrice(
                        (string) $product->getRawOriginal('price'),
                        (int) $product->discount_percent
                    )
                    : 0;
                $lineTotalMinorUnits = $unitPriceMinorUnits * (int) $cartItem->quantity;
                $subtotalMinorUnits += $lineTotalMinorUnits;

                return [
                    'name' => $product?->name ?? 'Sản phẩm',
                    'image_path' => $product?->image
                        ?? $product?->images?->firstWhere('is_primary', true)?->path
                        ?? $product?->images?->first()?->path,
                    'quantity' => (int) $cartItem->quantity,
                    'unit_price_minor_units' => $unitPriceMinorUnits,
                    'line_total_minor_units' => $lineTotalMinorUnits,
                ];
            })
            ->values();

        return [
            'items' => $items,
            'subtotal' => Money::fromMinorUnits($subtotalMinorUnits),
            'subtotal_minor_units' => $subtotalMinorUnits,
        ];
    }

    public function add(?User $user, string $sessionId, ?string $pendingGuestSessionId, int $productId, int $quantity): Product
    {
        if ($quantity < 1 || $quantity > 99) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng phải từ 1 đến 99.']);
        }

        return DB::transaction(function () use ($user, $sessionId, $pendingGuestSessionId, $productId, $quantity): Product {
            $product = Product::query()->active()->orderBy('id')->lockForUpdate()->find($productId);
            if (! $product) {
                throw ValidationException::withMessages(['product_id' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.']);
            }

            $existing = $this->ownerQuery($user, $sessionId)->where('product_id', $productId)->lockForUpdate()->first();
            $visibleQuantity = $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)
                ->where('product_id', $productId)
                ->sum('quantity');

            if ($visibleQuantity + $quantity > min(99, (int) $product->stock)) {
                throw ValidationException::withMessages([
                    'quantity' => "Số lượng {$product->name} trong giỏ không được vượt quá 99 và tồn kho hiện có ({$product->stock}).",
                ]);
            }

            if ($existing) {
                $existing->increment('quantity', $quantity);
                if (! $user) {
                    $existing->expires_at = now()->addDays(self::GUEST_CART_RETENTION_DAYS);
                    $existing->save();
                }
            } else {
                $this->ownerQuery($user, $sessionId)->create([
                    ...$this->ownerAttributes($user, $sessionId),
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'selected' => true,
                    'expires_at' => $user ? null : now()->addDays(self::GUEST_CART_RETENTION_DAYS),
                ]);
            }

            return $product;
        });
    }

    public function updateQuantity(?User $user, string $sessionId, ?string $pendingGuestSessionId, int $cartId, int $quantity): void
    {
        if ($quantity < 1 || $quantity > 99) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng phải từ 1 đến 99.']);
        }

        DB::transaction(function () use ($user, $sessionId, $pendingGuestSessionId, $cartId, $quantity): void {
            $candidate = $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)->find($cartId);
            if (! $candidate) {
                abort(404);
            }

            $product = Product::query()->active()->orderBy('id')->lockForUpdate()->find($candidate->product_id);
            if (! $product) {
                throw ValidationException::withMessages(['quantity' => 'Sản phẩm đã ngừng kinh doanh. Hãy xóa sản phẩm khỏi giỏ hàng.']);
            }

            $row = $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)
                ->lockForUpdate()
                ->find($cartId);
            if (! $row) {
                abort(404);
            }

            $otherQuantity = $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)
                ->where('product_id', $product->id)
                ->where('id', '!=', $row->id)
                ->sum('quantity');

            if ($otherQuantity + $quantity > min(99, (int) $product->stock)) {
                throw ValidationException::withMessages([
                    'quantity' => "Số lượng {$product->name} trong giỏ không được vượt quá 99 và tồn kho hiện có ({$product->stock}).",
                ]);
            }

            $row->quantity = $quantity;
            if ($row->session_id !== null) {
                $row->expires_at = now()->addDays(self::GUEST_CART_RETENTION_DAYS);
            }
            $row->save();
        });
    }

    public function updateProductQuantity(?User $user, string $sessionId, ?string $pendingGuestSessionId, int $productId, int $quantity): void
    {
        if ($quantity < 1 || $quantity > 99) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng phải từ 1 đến 99.']);
        }

        DB::transaction(function () use ($user, $sessionId, $pendingGuestSessionId, $productId, $quantity): void {
            $product = Product::query()->active()->orderBy('id')->lockForUpdate()->find($productId);
            if (! $product) {
                throw ValidationException::withMessages(['quantity' => 'Sản phẩm đã ngừng kinh doanh. Hãy xóa sản phẩm khỏi giỏ hàng.']);
            }

            if ($quantity > min(99, (int) $product->stock)) {
                throw ValidationException::withMessages([
                    'quantity' => "Số lượng {$product->name} không được vượt quá 99 và tồn kho hiện có ({$product->stock}).",
                ]);
            }

            $rows = $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)
                ->where('product_id', $productId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                abort(404);
            }

            $primaryRow = $user
                ? ($rows->firstWhere('user_id', $user->id) ?? $rows->first())
                : $rows->first();
            $primaryRow->quantity = $quantity;
            if ($primaryRow->session_id !== null) {
                $primaryRow->expires_at = now()->addDays(self::GUEST_CART_RETENTION_DAYS);
            }
            $primaryRow->save();

            $rows->where('id', '!=', $primaryRow->id)->each->delete();
        });
    }

    public function deleteItem(?User $user, string $sessionId, ?string $pendingGuestSessionId, int $cartId): void
    {
        $row = $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)->find($cartId);
        if (! $row) {
            abort(404);
        }

        $row->delete();
    }

    public function deleteProduct(?User $user, string $sessionId, ?string $pendingGuestSessionId, int $productId): void
    {
        $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)
            ->where('product_id', $productId)
            ->delete();
    }

    public function clear(?User $user, string $sessionId, ?string $pendingGuestSessionId): void
    {
        $this->visibleItemsQuery($user, $sessionId, $pendingGuestSessionId)->delete();
    }

    /**
     * Merge available guest cart rows atomically; unavailable rows remain
     * attached to the guest session so the customer can remove or retry them.
     */
    public function mergeGuestCart(User $user, string $guestSessionId): array
    {
        return DB::transaction(function () use ($user, $guestSessionId): array {
            $guestRows = Cart::query()
                ->where('session_id', $guestSessionId)
                ->orderBy('product_id')
                ->get();

            if ($guestRows->isEmpty()) {
                return [];
            }

            $productIds = $guestRows->pluck('product_id')->unique()->sort()->values();
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $guestRows = Cart::query()
                ->where('session_id', $guestSessionId)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if ($guestRows->pluck('product_id')->unique()->sort()->values()->all() !== $productIds->all()) {
                throw ValidationException::withMessages([
                    'cart' => 'Giỏ khách vừa thay đổi. Vui lòng thử đăng nhập hoặc gộp giỏ lại.',
                ]);
            }

            $userRows = Cart::query()
                ->where('user_id', $user->id)
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $warnings = [];
            $mergedIds = [];

            foreach ($guestRows as $guestRow) {
                $product = $products->get($guestRow->product_id);
                $userRow = $userRows->get($guestRow->product_id);
                $targetQuantity = $guestRow->quantity + ($userRow?->quantity ?? 0);

                if (! $product || ! $product->is_active) {
                    $warnings[] = 'Một sản phẩm trong giỏ khách đã ngừng kinh doanh; sản phẩm vẫn được giữ lại để bạn xóa.';

                    continue;
                }

                if ($product->stock < 1) {
                    $warnings[] = "{$product->name} hiện đã hết hàng; sản phẩm vẫn được giữ trong giỏ khách để bạn xóa hoặc thử lại sau.";

                    continue;
                }

                $mergedQuantity = min($targetQuantity, (int) $product->stock, 99);
                if ($mergedQuantity < $targetQuantity) {
                    $warnings[] = "{$product->name} chỉ có thể giữ tối đa {$mergedQuantity} sản phẩm (tồn kho {$product->stock}, giới hạn mỗi sản phẩm 99); số lượng đã được điều chỉnh.";
                }

                if ($userRow) {
                    $userRow->quantity = $mergedQuantity;
                    $userRow->selected = $userRow->selected || $guestRow->selected;
                    $userRow->save();
                } else {
                    Cart::query()->create([
                        'user_id' => $user->id,
                        'product_id' => $guestRow->product_id,
                        'quantity' => $mergedQuantity,
                        'selected' => $guestRow->selected,
                    ]);
                }

                $mergedIds[] = $guestRow->id;
            }

            if ($mergedIds !== []) {
                Cart::query()->whereIn('id', $mergedIds)->delete();
            }

            return $warnings;
        });
    }

    /** Refresh the legacy drawer/header snapshot from the carts table. */
    public function legacySnapshot(?User $user, string $sessionId, ?string $pendingGuestSessionId = null): array
    {
        return $this->visibleItems($user, $sessionId, $pendingGuestSessionId)
            ->groupBy('product_id')
            ->map(function (Collection $rows): array {
                /** @var Cart $row */
                $row = $rows->first();
                $product = $row->product;
                $quantity = (int) $rows->sum('quantity');
                $imagePath = $product?->images->firstWhere('is_primary', true)?->path
                    ?? $product?->images->first()?->path
                    ?? $product?->image;

                if ($imagePath && (str_starts_with($imagePath, 'https://') || str_starts_with($imagePath, 'http://'))) {
                    $image = $imagePath;
                } else {
                    $image = $imagePath ? asset($imagePath) : 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=200&q=80';
                }

                return [
                    'id' => $row->product_id,
                    'name' => $product?->name ?? 'Sản phẩm không còn khả dụng',
                    'slug' => $product?->slug ?? '#',
                    'price' => (float) ($product?->final_price ?? $product?->price ?? 0),
                    'original_price' => (float) ($product?->price ?? 0),
                    'image' => $image,
                    'color' => $product?->color ?? '',
                    'stock' => (int) ($product?->stock ?? 0),
                    'quantity' => $quantity,
                ];
            })
            ->all();
    }

    private function ownerQuery(?User $user, string $sessionId): Builder
    {
        return Cart::query()->when(
            $user,
            fn (Builder $query) => $query->where('user_id', $user->id),
            fn (Builder $query) => $query->where('session_id', $sessionId)
        );
    }

    private function ownerAttributes(?User $user, string $sessionId): array
    {
        return $user
            ? ['user_id' => $user->id, 'session_id' => null]
            : ['user_id' => null, 'session_id' => $sessionId];
    }

    private function visibleItemsQuery(?User $user, string $sessionId, ?string $pendingGuestSessionId): Builder
    {
        if (! $user || ! $pendingGuestSessionId) {
            return $this->ownerQuery($user, $sessionId);
        }

        return Cart::query()->where(function (Builder $query) use ($user, $pendingGuestSessionId): void {
            $query->where('user_id', $user->id)->orWhere('session_id', $pendingGuestSessionId);
        });
    }
}
