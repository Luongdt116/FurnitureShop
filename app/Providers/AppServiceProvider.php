<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\UserAddress;
use App\Policies\CategoryPolicy;
use App\Policies\CouponPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RevenueReportPolicy;
use App\Policies\UserAddressPolicy;
use App\Services\StorefrontCatalogService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\ViewErrorBag;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(StorefrontCatalogService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::share('errors', new ViewErrorBag);
        View::composer(
            ['layouts.partials.storefront-header', 'layouts.partials.storefront-footer'],
            static function ($view): void {
                $view->with('navigationCategories', app(StorefrontCatalogService::class)->getNavigationCategories());
            }
        );

        if ($this->app->isProduction() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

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

        Gate::define('reports.view', [RevenueReportPolicy::class, 'view']);
        Gate::define('reports.export', [RevenueReportPolicy::class, 'export']);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(UserAddress::class, UserAddressPolicy::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        $emailAndIpKey = static function (Request $request): string {
            $email = mb_strtolower(trim((string) $request->input('email', 'guest')));

            return ($email !== '' ? $email : 'guest').'|'.$request->ip();
        };

        $userOrEmailAndIpKey = static function (Request $request) use ($emailAndIpKey): string {
            $userId = $request->user()?->getAuthIdentifier();

            return $userId !== null
                ? 'user:'.$userId.'|'.$request->ip()
                : $emailAndIpKey($request);
        };

        $userOrIpKey = static function (Request $request): string {
            $userId = $request->user()?->getAuthIdentifier();

            return ($userId !== null ? 'user:'.$userId : 'guest').'|'.$request->ip();
        };

        $lookupCodeHash = static function (Request $request): string {
            return hash('sha256', strtoupper(trim((string) $request->input('order_code'))));
        };

        RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(5)->by($emailAndIpKey($request)));
        RateLimiter::for('register', static fn (Request $request): Limit => Limit::perMinute(5)->by($emailAndIpKey($request)));
        RateLimiter::for('password-reset', static fn (Request $request): Limit => Limit::perMinute(5)->by($emailAndIpKey($request)));
        RateLimiter::for('orders-lookup', static function (Request $request) use ($lookupCodeHash): array {
            $codeHash = $lookupCodeHash($request);

            return [
                Limit::perMinute(10)->by('orders-lookup:ip:'.$request->ip()),
                Limit::perMinute(3)->by('orders-lookup:ip-code:'.$request->ip().':'.$codeHash),
            ];
        });
        RateLimiter::for('newsletter', static fn (Request $request): Limit => Limit::perMinute(5)->by($emailAndIpKey($request)));
        RateLimiter::for('contact', static fn (Request $request): Limit => Limit::perMinute(5)->by($userOrEmailAndIpKey($request)));
        RateLimiter::for('chat', static fn (Request $request): Limit => Limit::perMinute(30)->by($userOrIpKey($request)));
        RateLimiter::for('cart-write', static fn (Request $request): Limit => Limit::perMinute(60)->by($userOrIpKey($request)));
        RateLimiter::for('checkout', static fn (Request $request): Limit => Limit::perMinute(10)->by($userOrIpKey($request)));
        RateLimiter::for('export', static fn (Request $request): Limit => Limit::perMinute(5)->by($userOrIpKey($request)));
        RateLimiter::for('admin-write', static fn (Request $request): Limit => Limit::perMinute(30)->by($userOrIpKey($request)));
        RateLimiter::for('catalog-search', static fn (Request $request): Limit => Limit::perMinute(60)->by($userOrIpKey($request)));
    }
}
