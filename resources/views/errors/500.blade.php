@extends('layouts.storefront')

@section('title', '500 - Sự cố hệ thống | AURA LIVING')

@section('content')
    @include('errors.partials.storefront-error', [
        'code' => 500,
        'icon' => 'fas fa-screwdriver-wrench',
        'heading' => 'Hệ thống đang gặp sự cố tạm thời',
        'description' => 'Yêu cầu của bạn chưa thể hoàn tất lúc này. Đội ngũ kỹ thuật đã ghi nhận và đang xử lý, vui lòng thử lại sau.',
    ])
@endsection
