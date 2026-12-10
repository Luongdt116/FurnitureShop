@extends('layouts.storefront')

@section('title', '404 - Không tìm thấy trang | AURA LIVING')

@section('content')
    @include('errors.partials.storefront-error', [
        'code' => 404,
        'icon' => 'fas fa-compass',
        'heading' => 'Không tìm thấy trang bạn yêu cầu',
        'description' => 'Liên kết có thể đã thay đổi, sản phẩm đã ngừng kinh doanh hoặc địa chỉ truy cập không tồn tại.',
    ])
@endsection
