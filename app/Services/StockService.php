<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\ReturnRequestItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use LogicException;

class StockService
{
    /** Restock cancelled order lines once, after the caller locks order then payments. */
    public function restockForCancellation(Order $order, ?User $actor = null): void
    {
        $this->assertTransaction('StockService::restockForCancellation');

        $items = $order->items()->orderBy('product_id')->orderBy('id')->lockForUpdate()->get();
        $deductedItemIds = ProductStockMovement::query()
            ->whereIn('order_item_id', $items->modelKeys())
            ->where('movement_type', 'order_deducted')
            ->pluck('order_item_id')
            ->all();
        $deductedLookup = array_fill_keys($deductedItemIds, true);
        $itemsToRestock = $items->filter(fn ($item): bool => isset($deductedLookup[$item->id]));
        $productIds = $itemsToRestock->pluck('product_id')->unique()->sort()->values();
        $products = Product::withTrashed()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($itemsToRestock as $item) {
            $product = $products->get($item->product_id);
            if (! $product) {
                throw ValidationException::withMessages([
                    'order' => 'Không thể hoàn kho vì thiếu sản phẩm trong đơn hàng.',
                ]);
            }

            $inserted = DB::table('product_stock_movements')->insertOrIgnore([
                'product_id' => $product->id,
                'order_item_id' => $item->id,
                'movement_type' => 'order_cancelled_restocked',
                'direction' => 'in',
                'quantity' => $item->quantity,
                'actor_user_id' => $actor?->id,
                'note' => "Hoàn kho cho đơn {$order->order_code}",
                'created_at' => now(),
            ]);

            if ($inserted === 1) {
                $product->increment('stock', (int) $item->quantity);
            } else {
                $existing = ProductStockMovement::query()
                    ->where('order_item_id', $item->id)
                    ->where('movement_type', 'order_cancelled_restocked')
                    ->first();
                if (! $existing || $existing->direction !== 'in' || (int) $existing->quantity !== (int) $item->quantity) {
                    throw new LogicException("Order item {$item->id} has an invalid cancellation restock movement.");
                }
            }
        }
    }

    /** Restock one inspected return line once using its dedicated unique movement key. */
    public function restockForReturnItem(ReturnRequestItem $returnItem, User $actor, string $note): void
    {
        $this->assertTransaction('StockService::restockForReturnItem');
        if (! Schema::hasColumn('product_stock_movements', 'return_request_item_id')) {
            throw ValidationException::withMessages([
                'items' => 'Cơ sở dữ liệu chưa hỗ trợ ghi nhận hoàn kho theo dòng đổi trả. Hãy áp dụng migration mới nhất.',
            ]);
        }

        $orderItem = $returnItem->orderItem()->firstOrFail();
        $quantity = (int) $returnItem->quantity;
        if ($quantity < 1) {
            throw ValidationException::withMessages(['items' => 'Số lượng đổi/trả không hợp lệ.']);
        }

        $product = Product::withTrashed()
            ->whereKey($orderItem->product_id)
            ->lockForUpdate()
            ->firstOrFail();
        $cleanNote = trim($note);
        $inserted = DB::table('product_stock_movements')->insertOrIgnore([
            'product_id' => $product->id,
            'order_item_id' => null,
            'return_request_item_id' => $returnItem->id,
            'movement_type' => 'return_restocked',
            'direction' => 'in',
            'quantity' => $quantity,
            'actor_user_id' => $actor->id,
            'note' => mb_substr($cleanNote !== '' ? $cleanNote : 'Nhập lại kho sau khi kiểm tra đổi/trả', 0, 255),
            'created_at' => now(),
        ]);

        if ($inserted === 1) {
            $product->increment('stock', $quantity);

            return;
        }

        $existing = ProductStockMovement::query()
            ->where('return_request_item_id', $returnItem->id)
            ->first();
        if (! $existing || $existing->movement_type !== 'return_restocked'
            || $existing->direction !== 'in' || (int) $existing->quantity !== $quantity) {
            throw new LogicException("Return item {$returnItem->id} has an invalid restock movement.");
        }
    }

    /** Apply a signed stock delta for an authenticated administrator. */
    public function adjustByAdmin(Product|int $productOrId, int $delta, User $admin, string $note): void
    {
        $this->assertTransaction('StockService::adjustByAdmin');
        if (! $admin->isAdmin() || ! $admin->is_active) {
            throw ValidationException::withMessages(['actor' => 'Tài khoản không có quyền điều chỉnh tồn kho.']);
        }

        $productId = $productOrId instanceof Product ? (int) $productOrId->id : $productOrId;
        $product = Product::withTrashed()->whereKey($productId)->lockForUpdate()->firstOrFail();
        if ($delta === 0) {
            return;
        }

        $previousStock = (int) $product->stock;
        $newStock = $previousStock + $delta;
        if ($newStock < 0 || $newStock > 4_294_967_295) {
            throw ValidationException::withMessages(['stock' => 'Số lượng điều chỉnh vượt giới hạn tồn kho hợp lệ.']);
        }

        $product->stock = $newStock;
        $product->save();
        ProductStockMovement::query()->create([
            'product_id' => $product->id,
            'order_item_id' => null,
            'movement_type' => 'admin_adjustment',
            'direction' => $delta > 0 ? 'in' : 'out',
            'quantity' => abs($delta),
            'actor_user_id' => $admin->id,
            'note' => mb_substr(trim($note) !== '' ? trim($note) : 'Điều chỉnh tồn kho quản trị', 0, 255),
            'created_at' => now(),
        ]);
    }

    /** Deduct order quantities once and record movements in the caller transaction. */
    public function deductForOrder(Order $order, User $actor): void
    {
        $this->assertTransaction('StockService::deductForOrder');

        $items = $order->items()->orderBy('product_id')->orderBy('id')->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Đơn hàng chưa có sản phẩm để trừ tồn kho.']);
        }

        $itemIds = $items->modelKeys();
        $existingMovementCount = ProductStockMovement::query()
            ->where('movement_type', 'order_deducted')
            ->whereIn('order_item_id', $itemIds)
            ->count();

        if ($existingMovementCount === count($itemIds)) {
            return;
        }

        if ($existingMovementCount > 0) {
            throw new LogicException("Order {$order->id} has an incomplete stock deduction record.");
        }

        $quantities = $items->groupBy('product_id')
            ->map(fn ($productItems): int => (int) $productItems->sum('quantity'));
        $productIds = $quantities->keys()->map(fn ($id): int => (int) $id)->sort()->values();
        $products = Product::withTrashed()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $existingMovementCount = ProductStockMovement::query()
            ->where('movement_type', 'order_deducted')
            ->whereIn('order_item_id', $itemIds)
            ->count();
        if ($existingMovementCount === count($itemIds)) {
            return;
        }
        if ($existingMovementCount > 0) {
            throw new LogicException("Order {$order->id} has an incomplete stock deduction record.");
        }

        foreach ($productIds as $productId) {
            $product = $products->get($productId);
            $quantity = $quantities->get($productId, 0);
            if (! $product || $product->trashed() || ! $product->is_active) {
                throw ValidationException::withMessages([
                    'cart' => ($product?->name ?? 'Một sản phẩm trong đơn').' đã ngừng kinh doanh.',
                ]);
            }

            if ((int) $product->stock < $quantity) {
                throw ValidationException::withMessages([
                    'cart' => "{$product->name} không đủ hàng: cần {$quantity}, hiện còn {$product->stock}.",
                ]);
            }
        }

        foreach ($productIds as $productId) {
            $products->get($productId)->decrement('stock', $quantities->get($productId));
        }

        $now = now();
        $movements = $items->map(fn ($item): array => [
            'product_id' => $item->product_id,
            'order_item_id' => $item->id,
            'movement_type' => 'order_deducted',
            'direction' => 'out',
            'quantity' => $item->quantity,
            'actor_user_id' => $actor->id,
            'note' => "Trừ tồn kho cho đơn {$order->order_code}",
            'created_at' => $now,
        ])->all();

        DB::table('product_stock_movements')->insert($movements);
    }

    private function assertTransaction(string $method): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException("{$method} must run inside a database transaction.");
        }
    }
}
