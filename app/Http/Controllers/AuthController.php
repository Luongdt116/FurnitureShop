<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function showLogin(): View
    {
        return view('storefront.auth.login');
    }

    public function showRegister(): View
    {
        return view('storefront.auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $guestSessionId = $request->session()->get('pending_guest_cart_session_id') ?? $request->session()->getId();
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
            'redirect' => ['nullable', 'string', 'max:2048'],
        ]);
        $credentials['is_active'] = true;
        unset($credentials['remember'], $credentials['redirect']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Thông tin đăng nhập không chính xác hoặc tài khoản chưa kích hoạt.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $warnings = $this->cartService->mergeGuestCart(Auth::user(), $guestSessionId);

        if ($warnings !== []) {
            $request->session()->put('pending_guest_cart_session_id', $guestSessionId);

            return redirect()->route('cart.index')
                ->withErrors(['cart' => $warnings])
                ->with('warning', 'Đã đăng nhập. Một số sản phẩm trong giỏ khách cần được điều chỉnh; giỏ vẫn được giữ để bạn xử lý.');
        }

        $request->session()->forget('pending_guest_cart_session_id');

        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('success', 'Chào mừng Quản trị viên!');
        }

        return redirect()->intended($this->safeRedirect($request->input('redirect')))
            ->with('success', 'Đăng nhập thành công!');
    }

    public function register(Request $request): RedirectResponse
    {
        $guestSessionId = $request->session()->get('pending_guest_cart_session_id') ?? $request->session()->getId();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'regex:/^(03|05|07|08|09)[0-9]{8}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'redirect' => ['nullable', 'string', 'max:2048'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => 'customer',
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $warnings = $this->cartService->mergeGuestCart($user, $guestSessionId);

        if ($warnings !== []) {
            $request->session()->put('pending_guest_cart_session_id', $guestSessionId);

            return redirect()->route('cart.index')
                ->withErrors(['cart' => $warnings])
                ->with('warning', 'Tài khoản đã được tạo. Một số sản phẩm trong giỏ khách cần được điều chỉnh; giỏ vẫn được giữ để bạn xử lý.');
        }

        $request->session()->forget('pending_guest_cart_session_id');

        return redirect()->intended($this->safeRedirect($request->input('redirect')))
            ->with('success', 'Đăng ký tài khoản thành viên thành công!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản an toàn.');
    }

    private function safeRedirect(mixed $redirect): string
    {
        return is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')
            ? $redirect
            : route('account.profile');
    }
}
