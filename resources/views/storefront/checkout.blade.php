@extends('layouts.storefront')
@section('title', 'Thanh toán | AURA LIVING')
@section('content')
<section class="checkout-page" id="checkout-page"><div class="container">
<header class="checkout-page-header"><p class="cart-page-muted">AURA LIVING / Giỏ hàng / Thanh toán</p><h1 class="checkout-page-title">Hoàn tất đơn hàng</h1><p class="cart-page-muted">Thông tin và giá trị đơn hàng sẽ được xác nhận trên máy chủ trước khi tạo đơn.</p></header>
@if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@guest <div class="alert alert-info" role="status">Vui lòng <a href="{{ url('/login?redirect='.urlencode(url('/checkout'))) }}">đăng nhập</a> để tiếp tục thanh toán.</div> @endguest
<form action="{{ route('checkout.process') }}" method="POST" id="checkout-form">@csrf<input type="hidden" name="idempotency_key" value="{{ $idempotencyKey ?? old('idempotency_key') }}">
<div class="checkout-page-layout"><div>
<div class="checkout-page-card"><h2><i class="fa-regular fa-user me-2" aria-hidden="true"></i>Thông tin nhận hàng</h2><div class="checkout-page-address">
<div class="checkout-page-field"><label class="form-label" for="checkout-recipient">Họ tên người nhận</label><input class="form-control form-input" id="checkout-recipient" name="recipient_name" value="{{ old('recipient_name', $defaultAddress?->recipient_name ?? $customerName) }}" autocomplete="name" required></div>
<div class="checkout-page-field"><label class="form-label" for="checkout-phone">Số điện thoại</label><input class="form-control form-input" id="checkout-phone" name="phone" value="{{ old('phone', $defaultAddress?->phone ?? $customerPhone) }}" autocomplete="tel" required></div>
<div class="checkout-page-field"><label class="form-label" for="checkout-province">Tỉnh / Thành phố</label><input class="form-control form-input" id="checkout-province" name="province" value="{{ old('province', $defaultAddress?->province ?? '') }}" autocomplete="address-level1" required></div>
<div class="checkout-page-field"><label class="form-label" for="checkout-district">Quận / Huyện</label><input class="form-control form-input" id="checkout-district" name="district" value="{{ old('district', $defaultAddress?->district ?? '') }}" required></div>
<div class="checkout-page-field"><label class="form-label" for="checkout-ward">Phường / Xã</label><input class="form-control form-input" id="checkout-ward" name="ward" value="{{ old('ward', $defaultAddress?->ward ?? '') }}" required></div>
<div class="checkout-page-field"><label class="form-label" for="checkout-address">Địa chỉ cụ thể</label><input class="form-control form-input" id="checkout-address" name="address_line" value="{{ old('address_line', $defaultAddress?->address_line ?? '') }}" autocomplete="street-address" required></div>
</div><div class="checkout-page-field mb-0"><label class="form-label" for="checkout-note">Ghi chú giao hàng <span class="cart-page-muted">(không bắt buộc)</span></label><textarea class="form-control form-input" id="checkout-note" name="note" rows="3">{{ old('note') }}</textarea></div></div>
<div class="checkout-page-card"><h2><i class="fa-regular fa-credit-card me-2" aria-hidden="true"></i>Phương thức thanh toán</h2>
@foreach ($paymentMethods as $method)
    <label class="checkout-page-payment {{ old('payment_method') === $method['value'] ? 'is-selected' : '' }}" data-checkout-payment><input type="radio" name="payment_method" value="{{ $method['value'] }}" @checked(old('payment_method') === $method['value']) required><span><strong>{{ $method['label'] }} {{ $method['suffix'] }}</strong><br><small class="cart-page-muted">{{ $method['description'] }}</small></span></label>
@endforeach
</div></div>
<aside class="checkout-page-summary"><h2>Đơn hàng của bạn</h2>@forelse($summaryItems as $item)<div class="checkout-page-line"><img src="{{ asset('storage/'.($item['image_path'] ?? 'images/product-placeholder.webp')) }}" alt=""><div class="checkout-page-line-info"><strong>{{ $item['name'] }}</strong><div class="cart-page-muted">Số lượng: {{ $item['quantity'] }}</div></div><strong>{{ $item['line_total_display'] }}₫</strong></div>@empty<p class="cart-page-muted">Chưa có sản phẩm trong giỏ.</p>@endforelse
<div class="checkout-page-summary-row mt-3"><span>Tạm tính</span><strong>{{ $subtotalDisplay }}₫</strong></div><div class="checkout-page-summary-row"><span>Giao hàng</span><span>Sẽ xác nhận</span></div><div class="checkout-page-summary-total"><span>Tổng cộng</span><span>{{ $subtotalDisplay }}₫</span></div><button class="btn btn-primary w-100 mt-4" type="submit" id="checkout-submit">Đặt hàng</button><p class="cart-page-muted text-center mt-3 mb-0">Thông tin thanh toán được xử lý an toàn.</p></aside>
</div></form></div></section>
@endsection
