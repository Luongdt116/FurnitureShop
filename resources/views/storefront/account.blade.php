@extends('layouts.storefront')
@section('title', 'Tài khoản | AURA LIVING')
@section('content')
@php($activeTab = $tab ?? 'profile')
<section id="view-account" class="account-section" style="padding: 40px 0 80px;">
    <div class="container">
        @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
        @if (session('warning'))<div class="alert alert-warning" role="status">{{ session('warning') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <div class="account-layout">
            <aside class="account-sidebar">
                <div class="account-user-card">
                    <div class="account-avatar d-grid place-items-center" aria-hidden="true"><i class="fa-regular fa-user"></i></div>
                    <h3 style="font-size: 1.15rem; margin-bottom: 4px;">{{ auth()->user()->name }}</h3>
                    <div style="font-size: .82rem; color: var(--text-muted); margin-bottom: 8px;">{{ auth()->user()->email }}</div>
                    <span class="badge badge-vip"><i class="fas fa-crown"></i> Thành viên AURA LIVING</span>
                </div>
                <ul class="account-nav-list">
                    <li><a class="account-nav-item {{ $activeTab === 'orders' ? 'active' : '' }}" href="{{ route('orders.index') }}" id="account-nav-orders"><i class="fas fa-box-archive"></i> Đơn mua của tôi</a></li>
                    <li><a class="account-nav-item {{ $activeTab === 'profile' ? 'active' : '' }}" href="{{ route('account.profile') }}" id="account-nav-profile"><i class="fas fa-user-gear"></i> Thông tin cá nhân</a></li>
                    <li><a class="account-nav-item {{ $activeTab === 'addresses' ? 'active' : '' }}" href="{{ route('account.addresses') }}" id="account-nav-addresses"><i class="fas fa-map-location-dot"></i> Sổ địa chỉ giao hàng</a></li>
                    <li><a class="account-nav-item {{ $activeTab === 'password' ? 'active' : '' }}" href="{{ route('account.profile', ['tab' => 'password']) }}" id="account-nav-password"><i class="fas fa-key"></i> Đổi mật khẩu</a></li>
                    <li><form action="{{ route('logout') }}" method="POST" id="account-logout-form">@csrf<button class="account-nav-item" type="submit" id="account-logout-button"><i class="fas fa-arrow-right-from-bracket"></i> Đăng xuất</button></form></li>
                </ul>
            </aside>

            <div class="account-panels">
                @if ($activeTab === 'profile')
                    <section class="account-tab-panel checkout-card" id="accTab-profile">
                        <h2 class="checkout-card-title">Hồ sơ cá nhân</h2>
                        <form action="{{ route('account.profile.update') }}" method="POST" id="account-profile-form">@csrf @method('PATCH')
                            <div class="account-page-form-grid">
                                <div class="form-group"><label class="form-label" for="account-name">Họ và tên</label><input id="account-name" name="name" class="form-input" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" required></div>
                                <div class="form-group"><label class="form-label" for="account-email">Email tài khoản</label><input id="account-email" name="email" class="form-input" type="email" value="{{ old('email', auth()->user()->email) }}" data-original-email="{{ mb_strtolower(auth()->user()->email) }}" autocomplete="email" required></div>
                            </div>
                            <div class="form-group"><label class="form-label" for="account-phone">Số điện thoại</label><input id="account-phone" name="phone" class="form-input" type="tel" value="{{ old('phone', auth()->user()->phone) }}" autocomplete="tel"></div>
                            @php($emailWasChanged = mb_strtolower(trim((string) old('email', auth()->user()->email))) !== mb_strtolower(auth()->user()->email))
                            <div class="form-group account-email-password {{ $emailWasChanged ? '' : 'd-none' }}" id="account-email-password-wrap">
                                <label class="form-label" for="account-profile-current-password">Mật khẩu hiện tại <span class="text-muted">(để xác nhận đổi email)</span></label>
                                <input id="account-profile-current-password" name="current_password" class="form-input" type="password" autocomplete="current-password" @required($emailWasChanged)>
                            </div>
                            <button class="btn btn-primary" type="submit" id="account-profile-save">Lưu thay đổi</button>
                        </form>
                    </section>
                @elseif ($activeTab === 'password')
                    <section class="account-tab-panel checkout-card" id="accTab-password">
                        <h2 class="checkout-card-title">Đổi mật khẩu an toàn</h2>
                        <form action="{{ route('account.password.update') }}" method="POST" id="account-password-form">@csrf @method('PUT')
                            <div class="form-group"><label class="form-label" for="account-current-password">Mật khẩu hiện tại</label><input id="account-current-password" name="current_password" class="form-input" type="password" autocomplete="current-password" required></div>
                            <div class="form-group"><label class="form-label" for="account-new-password">Mật khẩu mới</label><input id="account-new-password" name="password" class="form-input" type="password" autocomplete="new-password" minlength="8" required><small class="text-muted">Tối thiểu 8 ký tự, gồm ít nhất một chữ cái và một chữ số.</small></div>
                            <div class="form-group"><label class="form-label" for="account-password-confirmation">Xác nhận mật khẩu mới</label><input id="account-password-confirmation" name="password_confirmation" class="form-input" type="password" autocomplete="new-password" required></div>
                            <button class="btn btn-primary" type="submit" id="account-password-save">Cập nhật mật khẩu</button>
                        </form>
                    </section>
                @elseif ($activeTab === 'addresses')
                    <section class="account-tab-panel checkout-card" id="accTab-addresses">
                        <h2 class="checkout-card-title">Sổ địa chỉ giao hàng</h2>
                        @php($addresses = $addresses ?? collect())
                        @forelse($addresses as $address)
                            <article class="checkout-card" id="account-address-{{ $address->id }}">
                                <div class="d-flex justify-content-between flex-wrap gap-3"><div><strong>{{ $address->recipient_name }}</strong> <span class="badge bg-light text-dark">{{ $address->is_default ? 'Mặc định' : 'Địa chỉ' }}</span><p class="mb-1 mt-2">{{ $address->address_line }}, {{ $address->ward }}, {{ $address->district }}, {{ $address->province }}</p><small>{{ $address->phone }}</small></div><div class="d-flex gap-2 align-items-start">
                                    @unless($address->is_default)<form action="{{ route('account.addresses.default', $address->id) }}" method="POST">@csrf @method('PATCH')<button class="btn btn-outline btn-sm" type="submit">Đặt mặc định</button></form>@endunless
                                    <form action="{{ route('account.addresses.destroy', $address->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa địa chỉ này không?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">Xóa</button></form>
                                </div></div>
                                <details class="mt-3"><summary class="btn btn-outline btn-sm">Chỉnh sửa địa chỉ</summary><form action="{{ route('account.addresses.update', $address->id) }}" method="POST" class="mt-3">@csrf @method('PUT')
                                    <div class="account-page-form-grid">
                                        @foreach(['recipient_name'=>'Người nhận','phone'=>'Số điện thoại','province'=>'Tỉnh / Thành phố','district'=>'Quận / Huyện','ward'=>'Phường / Xã','address_line'=>'Địa chỉ cụ thể'] as $field=>$label)<div class="form-group mb-3"><label class="form-label" for="address-{{ $field }}-{{ $address->id }}">{{ $label }}</label><input class="form-control form-input" name="addresses[{{ $address->id }}][{{ $field }}]" id="address-{{ $field }}-{{ $address->id }}" value="{{ old('addresses.'.$address->id.'.'.$field, $address->{$field}) }}" required></div>@endforeach
                                    </div><label class="d-flex gap-2 align-items-center mb-3"><input type="checkbox" name="addresses[{{ $address->id }}][is_default]" value="1" @checked(old('addresses.'.$address->id.'.is_default', $address->is_default))> Đặt làm địa chỉ mặc định</label><button class="btn btn-primary btn-sm" type="submit">Lưu địa chỉ</button>
                                </form></details>
                            </article>
                        @empty<p>Bạn chưa lưu địa chỉ giao hàng nào.</p>@endforelse
                        @if ($addresses->count() >= 10)
                            <p class="alert alert-info mt-4" role="status">Bạn đã đạt giới hạn 10 địa chỉ giao hàng.</p>
                        @else
                        <h3 class="checkout-card-title mt-4">Thêm địa chỉ</h3>
                        <form action="{{ route('account.addresses.store') }}" method="POST" id="account-address-form">@csrf<div class="account-page-form-grid">
                            @foreach(['recipient_name'=>'Người nhận','phone'=>'Số điện thoại','province'=>'Tỉnh / Thành phố','district'=>'Quận / Huyện','ward'=>'Phường / Xã','address_line'=>'Địa chỉ cụ thể'] as $field=>$label)@php($defaultValue = $field === 'recipient_name' ? auth()->user()->name : ($field === 'phone' ? auth()->user()->phone : ''))<div class="form-group mb-3"><label class="form-label" for="account-address-{{ $field }}">{{ $label }}</label><input class="form-control form-input" name="{{ $field }}" id="account-address-{{ $field }}" value="{{ old($field, $defaultValue) }}" required></div>@endforeach
                        </div><label class="d-flex gap-2 align-items-center mb-3"><input type="checkbox" name="is_default" value="1" @checked(old('is_default'))> Đặt làm địa chỉ mặc định</label><button class="btn btn-primary" type="submit">Lưu địa chỉ</button></form>
                        @endif
                    </section>
                @elseif ($activeTab === 'orders')
                    <section class="account-tab-panel" id="accTab-orders">
                        <div class="order-tabs-nav"><span class="order-tab-btn active">Tất cả đơn</span><span class="order-tab-btn">Đang xử lý</span><span class="order-tab-btn">Đang giao hàng</span><span class="order-tab-btn">Đã giao</span><span class="order-tab-btn">Đã hủy</span></div>
                        @php($orders = $orders ?? collect())
                        @forelse($orders as $order)
                            @php($paymentExpiresAt = $order->payment_expires_at)
                            <article class="order-card" id="account-order-{{ $order->id }}">
                                <header class="order-card-header"><div class="order-meta-info"><strong class="order-id-tag">{{ $order->order_code ?? '#'.$order->id }}</strong><span>{{ $order->created_at?->copy()->timezone(config('app.display_timezone', 'Asia/Ho_Chi_Minh'))->format('d/m/Y') }}</span></div><span class="badge bg-light text-dark">{{ $order->status_label ?? $order->status }}</span></header>
                                <div class="order-items-body"><div class="d-flex justify-content-between flex-wrap gap-2"><span>{{ $order->payment_method === 'cod' ? 'Thanh toán khi nhận hàng' : 'Thanh toán online' }} · {{ $order->payment_status }}</span><strong>{{ number_format($order->total ?? 0, 0, ',', '.') }}₫</strong></div>
                                    @if ($order->payment_method !== 'cod' && in_array($order->payment_status, ['pending', 'failed'], true) && $paymentExpiresAt && $order->status !== 'cancelled')
                                        <div class="account-payment-deadline" data-payment-countdown data-expires-at="{{ $paymentExpiresAt->copy()->utc()->toIso8601String() }}" role="status" aria-live="polite"><span>Hạn thanh toán: <time datetime="{{ $paymentExpiresAt->toIso8601String() }}">{{ $paymentExpiresAt->copy()->timezone(config('app.display_timezone', 'Asia/Ho_Chi_Minh'))->format('H:i, d/m/Y') }}</time></span><strong data-countdown-remaining>Đang tính thời gian còn lại…</strong></div>
                                    @endif
                            @if (in_array($order->status, ['preparing', 'awaiting_shipment'], true))<details><summary class="btn btn-outline btn-sm">Hủy đơn hàng</summary><form action="{{ route('orders.cancel', $order->id) }}" method="POST" class="mt-3">@csrf<label class="form-label" for="cancel-reason-{{ $order->id }}">Lý do hủy</label><textarea id="cancel-reason-{{ $order->id }}" name="reason" class="form-input" maxlength="255" required></textarea><button type="submit" class="btn btn-outline btn-sm mt-2">Xác nhận hủy</button></form></details>@endif
                        </div></article>@empty<div class="checkout-card">Bạn chưa có đơn hàng nào.</div>@endforelse
                    </section>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
    <script>
        (() => {
            const email = document.getElementById('account-email');
            const passwordWrap = document.getElementById('account-email-password-wrap');
            const password = document.getElementById('account-profile-current-password');
            if (!email || !passwordWrap || !password) return;

            const originalEmail = email.dataset.originalEmail;
            const updateEmailConfirmation = () => {
                const emailChanged = email.value.trim().toLocaleLowerCase() !== originalEmail;
                passwordWrap.classList.toggle('d-none', !emailChanged);
                password.required = emailChanged;
                if (!emailChanged) password.value = '';
            };

            email.addEventListener('input', updateEmailConfirmation);
            updateEmailConfirmation();
        })();
    </script>
@endpush
