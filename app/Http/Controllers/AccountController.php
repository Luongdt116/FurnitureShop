<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Requests\Account\UserAddressRequest;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(Request $request): View
    {
        $tab = $request->query('tab') === 'password' ? 'password' : 'profile';

        return view('storefront.account', ['tab' => $tab]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->safe()->only(['name', 'email', 'phone']);

        $user->fill($validated)->save();

        return to_route('account.profile')->with('success', 'Thông tin hồ sơ đã được cập nhật.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        Auth::logoutOtherDevices($validated['current_password']);
        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();
        $request->session()->regenerate();
        Log::info('Customer changed account password.', ['user_id' => $user->id]);

        return to_route('account.profile', ['tab' => 'password'])->with('success', 'Mật khẩu đã được cập nhật.');
    }

    public function addresses(Request $request): View
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return view('storefront.account', ['tab' => 'addresses', 'addresses' => $addresses]);
    }

    public function storeAddress(UserAddressRequest $request): RedirectResponse
    {
        Gate::authorize('create', UserAddress::class);
        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($user, $validated): void {
            $lockedUser = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $hasAddresses = $lockedUser->addresses()->exists();
            if ($lockedUser->addresses()->count() >= 10) {
                throw ValidationException::withMessages([
                    'address_limit' => 'Mỗi tài khoản chỉ được lưu tối đa 10 địa chỉ giao hàng.',
                ]);
            }

            $makeDefault = (bool) ($validated['is_default'] ?? false) || ! $hasAddresses;

            if ($makeDefault) {
                $lockedUser->addresses()->update(['is_default' => false]);
            }

            unset($validated['is_default']);
            $lockedUser->addresses()->create([...$validated, 'is_default' => $makeDefault]);
        }, 3);

        return to_route('account.addresses')->with('success', 'Địa chỉ giao hàng đã được thêm.');
    }

    public function updateAddress(UserAddressRequest $request, int $address): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($user, $address, $validated): void {
            $lockedUser = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $userAddress = $lockedUser->addresses()->whereKey($address)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $userAddress);
            $makeDefault = (bool) ($validated['is_default'] ?? false);

            if ($makeDefault) {
                $lockedUser->addresses()->whereKeyNot($userAddress->id)->update(['is_default' => false]);
            } elseif ($userAddress->is_default) {
                $replacementId = $lockedUser->addresses()->whereKeyNot($userAddress->id)->orderByDesc('created_at')->value('id');
                if ($replacementId) {
                    $lockedUser->addresses()->whereKey($replacementId)->update(['is_default' => true]);
                }
            }

            unset($validated['is_default']);
            $userAddress->fill([...$validated, 'is_default' => $makeDefault])->save();
        }, 3);

        return to_route('account.addresses')->with('success', 'Địa chỉ giao hàng đã được cập nhật.');
    }

    public function setDefaultAddress(Request $request, int $address): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $address): void {
            $lockedUser = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $userAddress = $lockedUser->addresses()->whereKey($address)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $userAddress);
            $lockedUser->addresses()->update(['is_default' => false]);
            $userAddress->update(['is_default' => true]);
        }, 3);

        return to_route('account.addresses')->with('success', 'Đã đặt địa chỉ giao hàng mặc định.');
    }

    public function destroyAddress(Request $request, int $address): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $address): void {
            $lockedUser = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $userAddress = $lockedUser->addresses()->whereKey($address)->lockForUpdate()->firstOrFail();
            Gate::authorize('delete', $userAddress);
            $wasDefault = $userAddress->is_default;
            $userAddress->delete();

            if ($wasDefault) {
                $replacement = $lockedUser->addresses()->orderByDesc('created_at')->first();
                $replacement?->update(['is_default' => true]);
            }
        }, 3);

        Log::info('Customer deleted a saved delivery address.', [
            'user_id' => $user->id,
            'address_id' => $address,
        ]);

        return to_route('account.addresses')->with('success', 'Địa chỉ giao hàng đã được xóa.');
    }
}
