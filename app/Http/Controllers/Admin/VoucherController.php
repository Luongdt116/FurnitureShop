<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\Coupon;
use App\Services\CouponService;
use App\Support\SqlLike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(
        private readonly CouponService $couponService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Coupon::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $coupons = Coupon::query()
            ->when($search !== '', static function ($query) use ($search): void {
                $pattern = SqlLike::contains(mb_substr($search, 0, 80));
                $query->where(static function ($sub) use ($pattern): void {
                    $sub->where('code', 'like', $pattern)
                        ->orWhere('description', 'like', $pattern);
                });
            })
            ->when($status === 'active', static fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', static fn ($query) => $query->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.vouchers.index', [
            'coupons' => $coupons,
            'search' => $search,
            'status' => $status,
            'editingCoupon' => null,
        ]);
    }

    public function edit(Coupon $voucher): View
    {
        Gate::authorize('update', $voucher);

        $coupons = Coupon::query()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.vouchers.index', [
            'coupons' => $coupons,
            'search' => '',
            'status' => '',
            'editingCoupon' => $voucher,
        ]);
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        Gate::authorize('create', Coupon::class);

        $validated = $request->validated();
        $code = $this->couponService->normalizeCode((string) $validated['code']);

        $coupon = DB::transaction(static fn (): Coupon => Coupon::create([
            'code' => $code,
            'description' => $validated['description'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'max_discount' => $validated['max_discount'] ?? null,
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]));

        Log::info('Admin created coupon.', [
            'admin_id' => $request->user()?->getAuthIdentifier(),
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
        ]);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Đã tạo mã giảm giá {$coupon->code} thành công.");
    }

    public function update(SaveCouponRequest $request, Coupon $voucher): RedirectResponse
    {
        Gate::authorize('update', $voucher);

        $validated = $request->validated();
        $code = $this->couponService->normalizeCode((string) $validated['code']);

        DB::transaction(static function () use ($voucher, $validated, $code): void {
            $locked = Coupon::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'code' => $code,
                'description' => $validated['description'] ?? null,
                'discount_type' => $validated['discount_type'],
                'discount_value' => $validated['discount_value'],
                'max_discount' => $validated['max_discount'] ?? null,
                'min_order_amount' => $validated['min_order_amount'] ?? 0,
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'usage_limit' => $validated['usage_limit'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);
        });

        Log::info('Admin updated coupon.', [
            'admin_id' => $request->user()?->getAuthIdentifier(),
            'coupon_id' => $voucher->id,
            'code' => $code,
        ]);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Đã cập nhật mã giảm giá {$code} thành công.");
    }

    public function destroy(Request $request, Coupon $voucher): RedirectResponse
    {
        Gate::authorize('delete', $voucher);

        $code = $voucher->code;
        $couponId = $voucher->id;

        DB::transaction(static function () use ($voucher): void {
            $voucher->update(['is_active' => false]);
            $voucher->delete();
        });

        Log::info('Admin deleted coupon.', [
            'admin_id' => $request->user()?->getAuthIdentifier(),
            'coupon_id' => $couponId,
            'code' => $code,
        ]);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Đã ngừng áp dụng và xóa mã giảm giá {$code}.");
    }
}
