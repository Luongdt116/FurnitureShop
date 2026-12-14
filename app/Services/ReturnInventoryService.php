<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnInventoryService
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Restock returned goods after inspection, as the return is completed.
     * The per-return-line movement key makes retries safe.
     */
    public function restockInspectedReturn(ReturnRequest $returnRequest, User $actor): void
    {
        if (! $actor->isAdmin() || ! $actor->is_active) {
            throw ValidationException::withMessages([
                'actor' => 'Tài khoản không có quyền ghi nhận hàng đổi/trả vào kho.',
            ]);
        }

        DB::transaction(function () use ($returnRequest, $actor): void {
            Order::query()
                ->whereKey($returnRequest->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRequest = ReturnRequest::query()
                ->whereKey($returnRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'inspected') {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ được nhập lại kho sau khi yêu cầu đã kiểm tra xong.',
                ]);
            }

            $items = $lockedRequest->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Yêu cầu đổi/trả không có sản phẩm để nhập lại kho.',
                ]);
            }

            $orderedItems = $items
                ->load('orderItem:id,product_id')
                ->sortBy(fn (ReturnRequestItem $item): int => (int) $item->orderItem->product_id);

            foreach ($orderedItems as $item) {
                $this->stockService->restockForReturnItem(
                    $item,
                    $actor,
                    'Nhập lại kho sau khi kiểm tra yêu cầu '.$lockedRequest->return_code
                );

            }
        }, 3);
    }
}
