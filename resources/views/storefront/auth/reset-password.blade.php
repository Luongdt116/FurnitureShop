@extends('layouts.storefront')
@section('title', 'Tạo mật khẩu mới | AURA LIVING')
@section('content')
<section class="auth-page" id="auth-page"><div class="auth-page-card"><p class="cart-page-muted">Bảo mật tài khoản</p><h1 class="auth-page-title">Tạo mật khẩu mới</h1><p class="auth-page-intro">Chọn mật khẩu mới để tiếp tục sử dụng tài khoản.</p>
@if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form action="{{ route('password.update') }}" method="POST" id="auth-reset-form">@csrf<input type="hidden" name="token" value="{{ $token }}">
<div class="auth-page-field"><label class="form-label" for="auth-reset-email">Email</label><input class="form-control form-input" type="email" id="auth-reset-email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required></div>
<div class="auth-page-field"><label class="form-label" for="auth-reset-password">Mật khẩu mới</label><div class="input-group"><input class="form-control form-input" type="password" id="auth-reset-password" name="password" autocomplete="new-password" minlength="8" required><button class="btn btn-outline" type="button" data-password-toggle="auth-reset-password" aria-controls="auth-reset-password" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></div><small class="text-muted">Tối thiểu 8 ký tự, gồm ít nhất một chữ cái và một chữ số.</small></div>
<div class="auth-page-field"><label class="form-label" for="auth-reset-confirmation">Xác nhận mật khẩu mới</label><div class="input-group"><input class="form-control form-input" type="password" id="auth-reset-confirmation" name="password_confirmation" autocomplete="new-password" required><button class="btn btn-outline" type="button" data-password-toggle="auth-reset-confirmation" aria-controls="auth-reset-confirmation" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></div></div>
<button class="btn btn-primary w-100" type="submit" id="auth-reset-submit">Cập nhật mật khẩu</button></form></div></section>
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
