<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\CancellationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpireOnlinePayments extends Command
{
    protected $signature = 'payments:expire-online';

    protected $description = 'Cancel unpaid online orders whose payment deadline has passed';

    public function handle(CancellationService $cancellations): int
    {
        Order::query()
            ->whereIn('payment_method', ['online_demo', 'vnpay', 'vietqr'])
            ->whereIn('payment_status', ['pending', 'failed', 'expired'])
            ->whereIn('status', ['preparing', 'awaiting_shipment'])
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())
            ->orderBy('id')
            ->select('id')
            ->chunkById(100, function ($orders) use ($cancellations): void {
                foreach ($orders as $order) {
                    try {
                        $cancellations->expireOnlinePayment((int) $order->id);
                    } catch (Throwable $exception) {
                        Log::error('Could not expire unpaid online order.', [
                            'order_id' => (int) $order->id,
                            'exception' => $exception::class,
                        ]);
                    }
                }
            });

        return self::SUCCESS;
    }
}
