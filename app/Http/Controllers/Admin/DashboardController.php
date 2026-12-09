<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RevenueCalculationService;
use App\Support\CacheKeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected RevenueCalculationService $revenueService
    ) {}

    public function redirectRoot(): RedirectResponse
    {
        return redirect()->route('admin.dashboard');
    }

    /**
     * Display Admin KPI Dashboard with 6-month accounting trend (cached up to
     * 5 minutes), category shares, 10 recent orders, and top-selling products.
     */
    public function index(): View
    {
        Gate::authorize('reports.view');

        $cachedSummary = Cache::remember(
            CacheKeys::adminDashboardSummary(),
            CacheKeys::TTL_ADMIN_DASHBOARD,
            fn (): array => [
                'kpi' => $this->revenueService->getSummaryMetrics(),
                'revenueTrend' => $this->revenueService->getMonthlyRevenueTrend(6),
                'categoryBreakdown' => $this->revenueService->getCategoryBreakdown(),
                'customerCount' => User::query()->where('role', 'customer')->count(),
            ]
        );

        $recentOrders = $this->revenueService->getRecentOrders(10);
        $topSellingProducts = $this->revenueService->getTopSellingProducts(5);

        return view('admin.dashboard', [
            'kpi' => $cachedSummary['kpi'],
            'revenueTrend' => $cachedSummary['revenueTrend'],
            'categoryBreakdown' => $cachedSummary['categoryBreakdown'],
            'customerCount' => $cachedSummary['customerCount'],
            'recentOrders' => $recentOrders,
            'topSellingProducts' => $topSellingProducts,
        ]);
    }
}
