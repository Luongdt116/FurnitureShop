@extends('layouts.storefront')

@section('title', '429 - Thao tác quá nhanh | AURA LIVING')

@section('content')
    @include('errors.partials.storefront-error', [
        'code' => 429,
        'icon' => 'fas fa-hourglass-half',
        'heading' => 'Bạn đang gửi yêu cầu quá nhanh',
        'description' => 'Hệ thống tạm giới hạn tần suất để bảo vệ tài khoản và dịch vụ. Vui lòng đợi ít phút trước khi thử lại.',
    ])
@endsection
