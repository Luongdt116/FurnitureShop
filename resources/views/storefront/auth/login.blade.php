@extends('layouts.storefront')

@section('title', 'Đăng nhập | AURA LIVING')

@php($redirectAfterAuth = request('redirect', session('url.intended')))

@section('content')
    <section class="auth-page" id="auth-page">
        <div class="container">
            <div class="auth-layout">
                <aside class="auth-showcase" aria-label="Giới thiệu AURA LIVING">
                    <div class="auth-brand"><span class="auth-brand-mark"><i class="fas fa-couch" aria-hidden="true"></i></span><span>AURA LIVING</span></div>
                    <div class="auth-showcase-copy">
                        <span class="auth-showcase-kicker">Không gian của riêng bạn</span>
                        <h2>Chào mừng bạn trở về.</h2>
                        <p>Đăng nhập để tiếp tục hành trình hoàn thiện tổ ấm và theo dõi đơn hàng của bạn.</p>
                    </div>
                    <div class="auth-showcase-note"><i class="fas fa-shield-halved" aria-hidden="true"></i> Thông tin tài khoản được bảo vệ an toàn</div>
                </aside>

                <div class="auth-panel">
                    <span class="auth-eyebrow">Tài khoản thành viên</span>
                    <h1 class="auth-page-title">Đăng nhập</h1>
                    <p class="auth-page-intro">Nhập thông tin tài khoản để tiếp tục mua sắm tại AURA LIVING.</p>

                    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form action="{{ route('login') }}" method="POST" id="auth-login-form">
                        @csrf
                        <input type="hidden" name="redirect" value="{{ $redirectAfterAuth }}">
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-login-email">Địa chỉ email</label>
                            <input class="form-control form-input @error('email') is-invalid @enderror" type="email" id="auth-login-email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="ban@email.com" aria-describedby="auth-login-email-error" required autofocus>
                            @error('email')<div id="auth-login-email-error" class="invalid-feedback d-block" role="alert">{{ $message }}</div>@enderror
                        </div>
                        <div class="auth-page-field">
                            <label class="form-label" for="auth-login-password">Mật khẩu</label>
                            <div class="input-group">
                                <input class="form-control form-input auth-password-input @error('password') is-invalid @enderror" type="password" id="auth-login-password" name="password" autocomplete="current-password" placeholder="Nhập mật khẩu" aria-describedby="auth-login-password-error" required>
                                <button class="btn" type="button" id="auth-password-toggle" aria-controls="auth-login-password" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                            </div>
                            @error('password')<div id="auth-login-password-error" class="invalid-feedback d-block" role="alert">{{ $message }}</div>@enderror
                        </div>
                        <div class="auth-page-links">
                            <label class="d-flex gap-2 align-items-center"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ghi nhớ đăng nhập</label>
                            <a href="{{ route('password.request') }}" id="auth-forgot-link">Quên mật khẩu?</a>
                        </div>
                        <button class="btn auth-submit w-100" type="submit" id="auth-login-submit">Đăng nhập <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>
                    <p class="auth-page-footer">Chưa có tài khoản? <a href="{{ route('register.show', array_filter(['redirect' => $redirectAfterAuth])) }}" id="auth-register-link">Tạo tài khoản mới</a></p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.getElementById('auth-password-toggle')?.addEventListener('click', function () {
            const input = document.getElementById(this.getAttribute('aria-controls'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            this.setAttribute('aria-pressed', String(show));
            this.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            this.querySelector('i')?.classList.toggle('fa-eye', !show);
            this.querySelector('i')?.classList.toggle('fa-eye-slash', show);
        });
    </script>
@endpush
