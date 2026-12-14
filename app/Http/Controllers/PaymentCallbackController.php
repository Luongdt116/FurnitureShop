<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\CancellationService;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    /**
     * Signature format: lowercase hex HMAC-SHA256 of
     * payment_id|order_code|transaction_code|status|amount formatted to two decimals.
     */
    public function __invoke(Request $request, CancellationService $cancellations): JsonResponse
    {
        $payload = $request->validate([
            'payment_id' => ['required', 'integer', 'min:1'],
            'order_code' => ['required', 'string', 'max:30'],
            'transaction_code' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:paid,failed'],
            'amount' => ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        $secret = (string) config('services.payment_callback.secret');
        if ($secret === '') {
            return response()->json(['message' => 'Payment callback is not configured.'], 503);
        }

        $canonical = implode('|', [
            $payload['payment_id'],
            $payload['order_code'],
            $payload['transaction_code'],
            $payload['status'],
            Money::fromMinorUnits(Money::toMinorUnits((string) $payload['amount'])),
        ]);
        $expected = hash_hmac('sha256', $canonical, $secret);
        if (! hash_equals($expected, strtolower($payload['signature']))) {
            return response()->json(['message' => 'Invalid payment callback signature.'], 401);
        }

        try {
            $result = DB::transaction(function () use ($payload, $cancellations): array {
                $candidate = Payment::query()->findOrFail($payload['payment_id']);
                $order = Order::query()->whereKey($candidate->order_id)->lockForUpdate()->firstOrFail();
                $payments = Payment::query()
                    ->where('order_id', $order->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $payment = $payments->firstWhere('id', (int) $payload['payment_id']);

                abort_unless($payment, 404);
                abort_unless(in_array($order->payment_method, ['online_demo', 'vnpay', 'vietqr'], true), 422);
                abort_unless(hash_equals((string) $order->order_code, (string) $payload['order_code']), 422);
                abort_unless(
                    Money::toMinorUnits((string) $payment->amount) === Money::toMinorUnits((string) $payload['amount'])
                        && Money::toMinorUnits((string) $order->total) === Money::toMinorUnits((string) $payload['amount']),
                    422
                );

                $transactionCodeUsed = Payment::query()
                    ->where('transaction_code', $payload['transaction_code'])
                    ->where('id', '<>', $payment->id)
                    ->exists();
                abort_if($transactionCodeUsed, 409, 'Transaction code already used.');

                if (in_array($payment->status, ['paid', 'completed', 'refund_pending', 'refunded'], true)) {
                    if ($payment->transaction_code !== $payload['transaction_code']) {
                        abort(409, 'Payment already has a different transaction code.');
                    }

                    return ['status' => $payment->status, 'late' => $order->status === 'cancelled'];
                }

                if ($order->status === 'cancelled') {
                    if ($payload['status'] === 'paid') {
                        $payment->status = 'refund_pending';
                        $payment->transaction_code = $payload['transaction_code'];
                        $payment->paid_at = now();
                        $payment->needs_reconciliation = true;
                        $payment->save();
                        $order->payment_status = 'refund_pending';
                        $order->save();
                        Log::warning('Late payment received for cancelled order; reconciliation required.', [
                            'order_id' => $order->id,
                            'payment_id' => $payment->id,
                        ]);
                    }

                    return ['status' => $payment->fresh()->status, 'late' => true];
                }

                if ($cancellations->isOnlineOrderExpired($order)) {
                    $cancellations->expireLockedOnlineOrder($order, $payments);
                    if ($payload['status'] === 'paid') {
                        $payment->status = 'refund_pending';
                        $payment->transaction_code = $payload['transaction_code'];
                        $payment->paid_at = now();
                        $payment->needs_reconciliation = true;
                        $payment->save();
                        $order->payment_status = 'refund_pending';
                        $order->save();
                        Log::warning('Payment arrived after its deadline; reconciliation required.', [
                            'order_id' => $order->id,
                            'payment_id' => $payment->id,
                        ]);
                    }

                    return ['status' => $payment->fresh()->status, 'late' => true];
                }

                if ($payload['status'] === 'paid') {
                    $payment->status = 'paid';
                    $payment->transaction_code = $payload['transaction_code'];
                    $payment->paid_at = now();
                    $payment->save();
                    $order->payment_status = 'paid';
                    $order->save();
                } else {
                    $payment->status = 'failed';
                    $payment->transaction_code = $payload['transaction_code'];
                    $payment->save();
                    $order->payment_status = 'failed';
                    $order->save();
                }

                return ['status' => $payment->status, 'late' => false];
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Transaction code already used.'], 409);
        }

        return response()->json($result);
    }
}
