<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CancellationService
{
    public const PAYMENT_TIMEOUT_REASON = 'Quá thời gian thanh toán';

    public function __construct(private readonly StockService $stockService) {}

    public function cancelByCustomer(int $orderId, User $customer, string $reason): bool
    {
        return $this->cancelById($orderId, 'customer', $customer, $reason);
    }

    public function cancelByAdmin(int $orderId, User $admin, string $reason): bool
    {
        abort_unless($admin->isAdmin() && $admin->is_active, 403);

        return $this->cancelById($orderId, 'admin', $admin, $reason);
    }

    public function expireOnlinePayment(int $orderId): bool
    {
        return $this->cancelById($orderId, 'system', null, self::PAYMENT_TIMEOUT_REASON);
    }

    /** Compatibility entry point used by the customer/admin order controllers. */
    public function cancel(Order $order, string $reason, ?User $actor, string $actorType): Order
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 255) {
            throw ValidationException::withMessages([
                'reason' => 'Lý do hủy là bắt buộc và không được vượt quá 255 ký tự.',
            ]);
        }

        $cancelled = match ($actorType) {
            'customer' => $actor ? $this->cancelByCustomer($order->id, $actor, $reason) : false,
            'admin' => $actor ? $this->cancelByAdmin($order->id, $actor, $reason) : false,
            'system' => $actor === null ? $this->expireOnlinePayment($order->id) : false,
            default => throw ValidationException::withMessages(['actor' => 'Tác nhân hủy đơn không hợp lệ.']),
        };

        if (! $cancelled) {
            throw ValidationException::withMessages([
                'order' => 'Đơn hàng không còn ở trạng thái có thể hủy.',
            ]);
        }

        return Order::query()->with(['payments', 'statusHistories'])->findOrFail($order->id);
    }

    /**
     * Use from another transaction after the caller has locked the order first,
     * then all of its payment rows. This is also used by payment callbacks that
     * arrive after the deadline but before the scheduler runs.
     */
    public function expireLockedOnlineOrder(Order $order, Collection $payments): bool
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException('expireLockedOnlineOrder must run inside the caller transaction.');
        }

        return $this->cancelLocked($order, $payments, 'system', null, self::PAYMENT_TIMEOUT_REASON, now());
    }

    public function isOnlineOrderExpired(Order $order, ?Carbon $at = null): bool
    {
        return $this->isPaymentExpired($order, $at ?? now());
    }

    private function cancelById(int $orderId, string $actorType, ?User $actor, string $reason): bool
    {
        if ($actorType !== 'system') {
            $reason = $this->validatedReason($reason);
        }

        $cancelled = DB::transaction(function () use ($orderId, $actorType, $actor, $reason): bool {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            if ($actorType === 'customer' && $order->user_id !== $actor?->id) {
                abort(404);
            }

            $payments = Payment::query()
                ->where('order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            return $this->cancelLocked($order, $payments, $actorType, $actor, $reason, now());
        }, 3);

        if ($cancelled) {
            Log::info('Order cancelled.', [
                'order_id' => $orderId,
                'actor_type' => $actorType,
                'actor_user_id' => $actor?->id,
            ]);
        }

        return $cancelled;
    }

    private function cancelLocked(
        Order $order,
        Collection $payments,
        string $actorType,
        ?User $actor,
        string $reason,
        Carbon $now
    ): bool {
        if (in_array($order->status, ['cancelled', 'shipping', 'delivered'], true)) {
            return false;
        }

        if (! in_array($order->status, ['preparing', 'awaiting_shipment'], true)) {
            return false;
        }

        if ($actorType === 'system') {
            $onlineMethods = ['online_demo', 'vnpay', 'vietqr'];
            $unpaidStatuses = ['pending', 'failed', 'expired'];
            $hasPaidPayment = $payments->contains(fn (Payment $payment) => in_array($payment->status, ['paid', 'completed'], true));

            if (! in_array($order->payment_method, $onlineMethods, true)
                || ! in_array($order->payment_status, $unpaidStatuses, true)
                || $hasPaidPayment
                || ! $this->isOnlineOrderExpired($order, $now)) {

                return false;
            }
        }

        $this->stockService->restockForCancellation($order, $actor);


        $wasPaid = in_array($order->payment_status, ['paid', 'completed'], true)
            || $payments->contains(fn (Payment $payment) => in_array($payment->status, ['paid', 'completed'], true));
        $nextPaymentStatus = $actorType === 'system'
            ? 'expired'
            : ($wasPaid ? 'refund_pending' : 'cancelled');

        foreach ($payments as $payment) {
            if (in_array($payment->status, ['paid', 'completed'], true)) {
                $payment->status = 'refund_pending';
            } else {
                $payment->status = $nextPaymentStatus;
            }
            $payment->save();
        }

        $fromStatus = $order->status;
        $order->status = 'cancelled';
        $order->cancelled_by = $actorType;
        $order->cancel_reason = mb_substr($reason, 0, 255);
        $order->cancelled_at = $now;
        $order->payment_status = $wasPaid && $actorType !== 'system' ? 'refund_pending' : $nextPaymentStatus;
        $order->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $fromStatus,
            'to_status' => 'cancelled',
            'changed_by' => $actor?->id,
            'actor_type' => $actorType,
            'reason' => mb_substr($reason, 0, 255),
        ]);

        return true;
    }

    private function isPaymentExpired(Order $order, Carbon $now): bool
    {
        if (! $order->payment_expires_at || ! $order->created_at) {
            return false;
        }

        $minimumDeadline = $order->created_at->copy()->addMinutes(30);

        return $order->payment_expires_at->lessThanOrEqualTo($now)
            && $minimumDeadline->lessThanOrEqualTo($now);
    }

    private function validatedReason(string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 255) {
            throw ValidationException::withMessages([
                'reason' => 'Lý do hủy là bắt buộc và không được vượt quá 255 ký tự.',
            ]);
        }

        return $reason;
    }
}
