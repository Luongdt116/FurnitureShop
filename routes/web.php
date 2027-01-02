<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\OrderCancellationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLookupController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\ReturnRequestController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StorefrontController;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Web Routes - AURA LIVING (FurnitureShop)
|--------------------------------------------------------------------------
|
| Central routes registry for the AURA LIVING project.
| Standardized for 3 teammate modules:
| - Module 1 (Owner): Platform UI, Layouts, Storefront base, Admin Dashboard, Pure Accounting Reports.
| - Module 2 (Teammate 2): Catalog, Products, Categories, Attributes/Specs & Inventory Management.
| - Module 3 (Teammate 3): Orders, Checkout, Cart, Vouchers, Customer Accounts, Reviews & Returns.
|
*/

// =========================================================================
// SECTION 1: STOREFRONT PUBLIC & INFORMATIONAL ROUTES (Module 1 & 2)
// =========================================================================

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/catalog', [StorefrontController::class, 'catalog'])->name('catalog.index');
Route::get('/catalog/search', [StorefrontController::class, 'search'])->middleware('throttle:catalog-search')->name('catalog.search');
Route::get('/catalog/suggestions', [StorefrontController::class, 'searchSuggestions'])->middleware('throttle:catalog-search')->name('catalog.suggestions');
Route::get('/product/{slug}', [StorefrontController::class, 'productDetail'])->name('product.detail');
Route::post('/chat/webhook', [ChatController::class, 'webhook'])->middleware('throttle:30,1')->name('chat.webhook');

// Storefront Informational Pages (About, Contact, Policies)
Route::get('/about', [PublicPageController::class, 'about'])->name('about');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');
Route::get('/terms', [PublicPageController::class, 'terms'])->name('policy.terms');
Route::get('/return-policy', [PublicPageController::class, 'returns'])->name('policy.returns');

// Newsletter subscription
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:newsletter')
    ->name('newsletter.subscribe');

// =========================================================================
// SECTION 2: AUTHENTICATION & ACCESS CONTROL (RBAC Ready)
// =========================================================================

Route::get('/login', function () {
    return view('storefront.auth.login');
})->name('login.show');

Route::get('/register', function () {
    return view('storefront.auth.register');
})->name('register.show');

Route::post('/login', function (Request $request) {
    $guestSessionId = $request->session()->get('pending_guest_cart_session_id') ?? $request->session()->getId();
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);
    $credentials['is_active'] = true;

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $request->session()->regenerate();

        try {
            app(CartService::class)->mergeGuestCart(Auth::user(), $guestSessionId);
            $request->session()->forget('pending_guest_cart_session_id');
        } catch (ValidationException $exception) {
            $request->session()->put('pending_guest_cart_session_id', $guestSessionId);

            return redirect()->route('cart.index')
                ->withErrors($exception->errors())
                ->with('warning', 'Đã đăng nhập nhưng giỏ khách chưa thể gộp hoàn toàn. Các sản phẩm vẫn được giữ trong giỏ để bạn điều chỉnh.');
        }

        if (Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', 'Chào mừng Quản trị viên!');
        }
        $redirect = $request->input('redirect');
        if (! is_string($redirect) || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = route('account.profile');
        }

        return redirect()->intended($redirect)->with('success', 'Đăng nhập thành công!');
    }

    return back()->withErrors([
        'email' => 'Thông tin đăng nhập không chính xác hoặc tài khoản chưa kích hoạt.',
    ])->onlyInput('email');
})->name('login');

Route::post('/register', function (Request $request) {
    $guestSessionId = $request->session()->get('pending_guest_cart_session_id') ?? $request->session()->getId();
    $validated = $request->validate([
        'name' => 'required|string|max:150',
        'email' => 'required|email|unique:users,email',
        'phone' => ['required', 'regex:/^(03|05|07|08|09)[0-9]{8}$/'],
        'password' => 'required|min:8|confirmed',
    ]);

    $user = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'phone' => $validated['phone'],
        'password' => $validated['password'],
        'role' => 'customer',
        'is_active' => true,
    ]);

    Auth::login($user);
    $request->session()->regenerate();

    try {
        app(CartService::class)->mergeGuestCart($user, $guestSessionId);
        $request->session()->forget('pending_guest_cart_session_id');
    } catch (ValidationException $exception) {
        $request->session()->put('pending_guest_cart_session_id', $guestSessionId);

        return redirect()->route('cart.index')
            ->withErrors($exception->errors())
            ->with('warning', 'Tài khoản đã được tạo nhưng giỏ khách chưa thể gộp hoàn toàn. Các sản phẩm vẫn được giữ trong giỏ để bạn điều chỉnh.');
    }
    $redirect = $request->input('redirect');
    if (! is_string($redirect) || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
        $redirect = route('account.profile');
    }

    return redirect()->intended($redirect)->with('success', 'Đăng ký tài khoản thành viên thành công!');
})->name('register');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản an toàn.');
})->name('logout');

Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

// =========================================================================
// SECTION 3: CART, CHECKOUT & TRANSACTIONS (Module 1 & Teammate 3)
// =========================================================================

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');

Route::post('/cart/add', [CartController::class, 'store'])->name('cart.add');
Route::patch('/cart/products/{product}', [CartController::class, 'updateProduct'])->name('cart.product.update');
Route::patch('/cart/items/{cart}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{cart}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');

// Vouchers & Coupons in Cart
Route::post('/cart/coupon/apply', function (Request $request) {
    $code = strtoupper(trim($request->input('coupon_code', '')));
    if ($code === 'AURA10') {
        session()->put('applied_coupon', [
            'code' => 'AURA10',
            'discount_percent' => 10,
            'description' => 'Ưu đãi thành viên mới - Giảm 10%',
        ]);

        return back()->with('success', 'Áp dụng mã ưu đãi AURA10 thành công! Đã giảm 10%.');
    }

    return back()->with('error', 'Mã ưu đãi không hợp lệ hoặc đã hết lượt sử dụng.');
})->name('cart.coupon.apply');

Route::post('/cart/coupon/remove', function () {
    session()->forget('applied_coupon');

    return back()->with('info', 'Đã gỡ bỏ mã ưu đãi khỏi giỏ hàng.');
})->name('cart.coupon.remove');

// Checkout Process
Route::get('/checkout', [CheckoutController::class, 'index'])->middleware('auth')->name('checkout.index');
Route::post('/checkout/process', [CheckoutController::class, 'store'])->middleware('auth')->name('checkout.process');

// =========================================================================
// SECTION 4: CUSTOMER PORTAL, REVIEWS & RETURNS (Teammate 3)
// =========================================================================

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/account/addresses', [AccountController::class, 'addresses'])->name('account.addresses');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->whereNumber('address')->name('account.addresses.update');
    Route::patch('/account/addresses/{address}/default', [AccountController::class, 'setDefaultAddress'])->whereNumber('address')->name('account.addresses.default');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->whereNumber('address')->name('account.addresses.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{id}/expire', [OrderCancellationController::class, 'expireCustomer'])
        ->whereNumber('id')->name('orders.expire');
    Route::get('/orders/{order}/returns', [ReturnRequestController::class, 'index'])->name('orders.returns.index');
    Route::post('/orders/{order}/returns', [ReturnRequestController::class, 'store'])->name('orders.returns.store');
    Route::get('/orders/{order}/returns/{returnRequest}', [ReturnRequestController::class, 'show'])->name('orders.returns.show');
    Route::get('/orders/{order}/returns/{returnRequest}/evidence', [ReturnRequestController::class, 'evidence'])->name('orders.returns.evidence');
    Route::post('/orders/{order}/items/{orderItem}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
});

// Guest order lookup
Route::get('/orders-lookup', [OrderLookupController::class, 'index'])->name('orders.lookup');
Route::post('/orders-lookup', [OrderLookupController::class, 'verify'])
    ->middleware('throttle:orders-lookup')
    ->name('orders.lookup.verify');

// =========================================================================
// SECTION 5: ADMIN PORTAL & REPORTS (Module 1, Teammate 2 & Teammate 3)
// =========================================================================

Route::middleware(['auth', 'active', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // 5.1 Admin Root Redirect
    Route::get('/', [DashboardController::class, 'redirectRoot'])->name('index');

    // 5.2 Dashboard & Pure Accounting Reports (Module 1 - Done)
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('/reports/revenue', [ReportController::class, 'revenue'])->middleware('permission:reports.view')->name('reports.revenue');
    Route::get('/reports/revenue/export', [ReportController::class, 'exportRevenueCsv'])
        ->middleware('throttle:export')
        ->middleware('permission:reports.export')->name('reports.revenue.export');

    // 5.3 Products Management
    Route::get('/products', [AdminProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
    Route::get('/products/create', [AdminProductController::class, 'create'])->middleware('permission:products.create')->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->middleware(['throttle:admin-write', 'permission:products.create'])->name('products.store');
    Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->middleware('permission:products.update')->name('products.edit');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->middleware(['throttle:admin-write', 'permission:products.update'])->name('products.update');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->middleware(['throttle:admin-write', 'permission:products.delete'])->name('products.destroy');

    // 5.4 Categories Management
    Route::get('/categories', [AdminCategoryController::class, 'index'])->middleware('permission:categories.view')->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->middleware(['throttle:admin-write', 'permission:categories.create'])->name('categories.store');
    Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->middleware('permission:categories.update')->name('categories.edit');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->middleware(['throttle:admin-write', 'permission:categories.update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->middleware(['throttle:admin-write', 'permission:categories.delete'])->name('categories.destroy');

    // 5.5 Orders & Returns Management (Teammate 3 Slot)
    Route::get('/orders', [AdminOrderController::class, 'index'])->middleware('permission:orders.view')->name('orders.index');
    Route::get('/returns', [AdminOrderController::class, 'returnsIndex'])->middleware('permission:orders.view')->name('returns.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->middleware('permission:orders.view')->name('orders.show');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->middleware('permission:orders.update')->name('orders.status');
    Route::patch('/orders/{order}/tracking', [AdminOrderController::class, 'updateTracking'])->middleware('permission:orders.update')->name('orders.tracking');
    Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->middleware('permission:orders.cancel')->name('orders.cancel');
    Route::patch('/returns/{returnRequest}', [AdminOrderController::class, 'updateReturn'])->middleware('permission:returns.update')->name('returns.update');

    // 5.6 Vouchers & Promotion Management
    Route::get('/vouchers', [AdminVoucherController::class, 'index'])->middleware('permission:vouchers.view')->name('vouchers.index');
    Route::post('/vouchers', [AdminVoucherController::class, 'store'])->middleware(['throttle:admin-write', 'permission:vouchers.create'])->name('vouchers.store');
    Route::get('/vouchers/{voucher}/edit', [AdminVoucherController::class, 'edit'])->middleware('permission:vouchers.update')->name('vouchers.edit');
    Route::put('/vouchers/{voucher}', [AdminVoucherController::class, 'update'])->middleware(['throttle:admin-write', 'permission:vouchers.update'])->name('vouchers.update');
    Route::delete('/vouchers/{voucher}', [AdminVoucherController::class, 'destroy'])->middleware(['throttle:admin-write', 'permission:vouchers.delete'])->name('vouchers.destroy');

    // 5.7 Users & Members Management (Teammate 3 Slot)
    Route::get('/users', [AdminUserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::patch('/users/{user}', [AdminUserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
});
