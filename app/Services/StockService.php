<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class StockService
{
    /** Deduct order quantities once and record movements in the caller transaction. */
    public function deductForOrder(Order $order, User $actor): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('StockService::deductForOrder must run inside the order transaction.');
        }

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
            'return_request_item_id' => null,
            'movement_type' => 'order_deducted',
            'direction' => 'out',
            'quantity' => $item->quantity,
            'actor_user_id' => $actor->id,
            'note' => "Trừ tồn kho cho đơn {$order->order_code}",
            'created_at' => $now,
        ])->all();

        DB::table('product_stock_movements')->insert($movements);
    }
}
