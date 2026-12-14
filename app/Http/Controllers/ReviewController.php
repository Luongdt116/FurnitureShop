<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order, OrderItem $orderItem): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.between' => 'Đánh giá từ 1 đến 5 sao.',
            'image.image' => 'Ảnh đánh giá phải là tệp hình ảnh hợp lệ.',
        ]);

        $user = $request->user();
        abort_unless($user->hasPermissionTo('reviews.create'), 403);
        $ownedOrder = $user->orders()->whereKey($order->getKey())->firstOrFail();

        if ($ownedOrder->status !== 'delivered' || (int) $orderItem->order_id !== (int) $ownedOrder->id) {
            abort(404);
        }

        $storedImage = $request->hasFile('image')
            ? $request->file('image')->store('reviews', 'public')
            : null;

        try {
            DB::transaction(function () use ($user, $ownedOrder, $orderItem, $validated, $storedImage) {
                $lockedOrder = $user->orders()
                    ->whereKey($ownedOrder->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedOrder->status !== 'delivered') {
                    abort(404);
                }

                $lockedOrderItem = $lockedOrder->items()
                    ->whereKey($orderItem->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingReview = Review::withTrashed()
                    ->where(function ($query) use ($user, $lockedOrderItem) {
                        $query->where(function ($query) use ($user, $lockedOrderItem) {
                            $query->where('user_id', $user->id)
                                ->where('product_id', $lockedOrderItem->product_id);
                        })->orWhere('order_item_id', $lockedOrderItem->id);
                    })
                    ->lockForUpdate()
                    ->first();

                if ($existingReview) {
                    throw ValidationException::withMessages([
                        'rating' => 'Sản phẩm trong đơn hàng này đã được đánh giá.',
                    ]);
                }

                Review::create([
                    'user_id' => $user->id,
                    'product_id' => $lockedOrderItem->product_id,
                    'order_item_id' => $lockedOrderItem->id,
                    'rating' => $validated['rating'],
                    'comment' => $validated['comment'] ?? null,
                    'image' => $storedImage,
                    'status' => 'published',
                ]);
            });
        } catch (\Throwable $exception) {
            if ($storedImage) {
                Storage::disk('public')->delete($storedImage);
            }

            if ($exception instanceof QueryException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages([
                    'rating' => 'Sản phẩm trong đơn hàng này đã được đánh giá.',
                ]);
            }

            throw $exception;
        }

        return redirect()
            ->route('orders.show', $ownedOrder)
            ->with('success', 'Cảm ơn bạn đã đánh giá sản phẩm.');
    }
}
