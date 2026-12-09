@extends('layouts.storefront')

@section('title', '503 - Đang bảo trì hệ thống | AURA LIVING')

@section('content')
    @include('errors.partials.storefront-error', [
        'code' => 503,
        'icon' => 'fas fa-gears',
        'heading' => 'AURA LIVING đang bảo trì nâng cấp',
        'description' => 'Chúng tôi đang cập nhật hệ thống để phục vụ bạn tốt hơn. Vui lòng quay lại sau ít phút.',
    ])
@endsection
