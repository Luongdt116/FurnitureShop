@extends('layouts.storefront')

@section('title', 'Đăng ký | AURA LIVING')

@php($redirectAfterAuth = request('redirect', session('url.intended')))

@section('content')
    <section class="auth-page auth-page--register" id="auth-page">
        <div class="container">
            <div class="auth-layout">
                <aside class="auth-showcase" aria-label="Giới thiệu AURA LIVING">
                    <div class="auth-brand"><span class="auth-brand-mark"><i class="fas fa-couch" aria-hidden="true"></i></span><span>AURA LIVING</span></div>
                    <div class="auth-showcase-copy">
                        <span class="auth-showcase-kicker">Bắt đầu trải nghiệm</span>
                        <h2>Tổ ấm đẹp hơn, từ những lựa chọn của bạn.</h2>
                        <p>Tạo tài khoản để lưu địa chỉ giao hàng, quản lý đơn mua và nhận những ưu đãi dành riêng cho thành viên.</p>
                    </div>
                    <div class="auth-showcase-note"><i class="fas fa-sparkles" aria-hidden="true"></i> Một tài khoản, mọi tiện ích mua sắm</div>
                </aside>

                <div class="auth-panel">
                    <span class="auth-eyebrow">Gia nhập AURA LIVING</span>
                    <h1 class="auth-page-title">Tạo tài khoản</h1>
                    <p class="auth-page-intro">Điền thông tin bên dưới để bắt đầu.</p>
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form action="{{ route('register') }}" method="POST" id="auth-register-form">
                        @csrf
                        <input type="hidden" name="redirect" value="{{ $redirectAfterAuth }}">
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-register-name">Họ và tên</label>
                            <input class="form-control form-input" type="text" id="auth-register-name" name="name" value="{{ old('name') }}" autocomplete="name" placeholder="Nguyễn Văn An" required>
                        </div>
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-register-email">Địa chỉ email</label>
                            <input class="form-control form-input" type="email" id="auth-register-email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="ban@email.com" required>
                        </div>
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-register-phone">Số điện thoại</label>
                            <input class="form-control form-input" type="tel" id="auth-register-phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" placeholder="0912 345 678" required>
                        </div>
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-register-password">Mật khẩu</label>
                            <div class="input-group">
                                <input class="form-control form-input auth-password-input" type="password" id="auth-register-password" name="password" autocomplete="new-password" minlength="8" placeholder="Tối thiểu 8 ký tự" required>
                                <button class="btn" type="button" data-password-toggle="auth-register-password" aria-controls="auth-register-password" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                            </div>
                            <small>Tối thiểu 8 ký tự, gồm ít nhất một chữ cái và một chữ số.</small>
                        </div>
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-register-confirmation">Nhập lại mật khẩu</label>
                            <div class="input-group">
                                <input class="form-control form-input auth-password-input" type="password" id="auth-register-confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Nhập lại mật khẩu" required>
                                <button class="btn" type="button" data-password-toggle="auth-register-confirmation" aria-controls="auth-register-confirmation" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <button class="btn auth-submit w-100" type="submit" id="auth-register-submit">Tạo tài khoản <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>
                    <p class="auth-page-footer">Đã có tài khoản? <a href="{{ route('login.show', array_filter(['redirect' => $redirectAfterAuth])) }}" id="auth-login-link">Đăng nhập</a></p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordToggle);
                if (!input) return;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
                button.querySelector('i')?.classList.toggle('fa-eye', !show);
                button.querySelector('i')?.classList.toggle('fa-eye-slash', show);
            });
        });
    </script>
@endpush
