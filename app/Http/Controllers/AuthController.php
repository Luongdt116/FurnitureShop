<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginFormRequest;
use App\Http\Requests\Auth\RegisterFormRequest;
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

    public function login(LoginFormRequest $request): RedirectResponse
    {
        $guestSessionId = $request->session()->get('pending_guest_cart_session_id') ?? $request->session()->getId();
        $credentials = $request->safe()->only(['email', 'password']);
        $credentials['is_active'] = true;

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

        $intended = $request->session()->pull('url.intended');
        $destination = $this->safeRedirect($request->validated('redirect'))
            ?? $this->safeRedirect($intended)
            ?? route('account.profile');

        return redirect()->to($destination)
            ->with('success', 'Đăng nhập thành công!');
    }

    public function register(RegisterFormRequest $request): RedirectResponse
    {
        $guestSessionId = $request->session()->get('pending_guest_cart_session_id') ?? $request->session()->getId();
        $validated = $request->safe()->only(['name', 'email', 'phone', 'password']);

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

        $intended = $request->session()->pull('url.intended');
        $destination = $this->safeRedirect($request->validated('redirect'))
            ?? $this->safeRedirect($intended)
            ?? route('account.profile');

        return redirect()->to($destination)
            ->with('success', 'Đăng ký tài khoản thành viên thành công!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất tài khoản an toàn.');
    }

    private function safeRedirect(mixed $redirect): ?string
    {
        if (! is_string($redirect) || ! str_starts_with($redirect, '/')
            || str_starts_with($redirect, '//') || str_starts_with($redirect, '/\\')) {
            return null;
        }

        $parts = parse_url($redirect);

        return is_array($parts) && ! isset($parts['host']) && ! isset($parts['scheme']) ? $redirect : null;
    }
}
