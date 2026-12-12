<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ResetPasswordFormRequest;
use App\Http\Requests\Auth\SendPasswordResetFormRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('storefront.auth.forgot-password');
    }

    public function sendResetLinkEmail(SendPasswordResetFormRequest $request): RedirectResponse
    {
        Password::sendResetLink($request->safe()->only('email'));

        // Keep the response the same for registered and unregistered addresses.
        return back()->with('status', 'Nếu email đã đăng ký, hướng dẫn đặt lại mật khẩu sẽ được gửi đến hộp thư của bạn.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('storefront.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(ResetPasswordFormRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            Log::info('Customer reset account password.', ['user_id' => $user->id]);

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return to_route('login.show')->with('success', 'Mật khẩu đã được đặt lại. Vui lòng đăng nhập lại.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Liên kết đặt lại mật khẩu không hợp lệ, đã hết hạn hoặc đã được sử dụng.']);
    }
}
