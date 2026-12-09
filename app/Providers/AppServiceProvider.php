<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RateLimiter::for('orders-lookup', function (Request $request): array {
            $codeHash = hash('sha256', strtoupper(trim((string) $request->input('order_code'))));

            return [
                Limit::perMinute(10)->by('orders-lookup:ip:' . $request->ip()),
                Limit::perMinute(3)->by('orders-lookup:ip-code:' . $request->ip() . ':' . $codeHash),
            ];
        });

        // Catch N+1 and mass-assignment mistakes early in development. In
        // production, report lazy loads without breaking customer requests.
        Model::preventLazyLoading();
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            if ($this->app->isProduction()) {
                Log::warning('Eloquent lazy loading detected.', [
                    'model' => $model::class,
                    'relation' => $relation,
                ]);

                return;
            }

            throw new LazyLoadingViolationException($model, $relation);
        });
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
