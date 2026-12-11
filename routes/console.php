<?php

use App\Models\Cart;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:expire-online')->everyMinute()->withoutOverlapping();

Artisan::command('cart:prune-guest', function (): void {
    $deleted = 0;

    Cart::query()
        ->whereNull('user_id')
        ->whereNotNull('session_id')
        ->whereNotNull('expires_at')
        ->where('expires_at', '<=', now())
        ->chunkById(500, function ($rows) use (&$deleted): void {
            $ids = $rows->modelKeys();
            $deleted += Cart::query()->whereKey($ids)->delete();
        });

    $this->info("Đã xóa {$deleted} dòng giỏ guest hết hạn.");
})->purpose('Xóa các dòng giỏ guest đã hết hạn');

Schedule::command('cart:prune-guest')->daily()->withoutOverlapping();
