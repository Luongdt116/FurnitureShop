@extends('layouts.storefront')

@section('title', '419 - Phiên làm việc hết hạn | AURA LIVING')

@section('content')
    @include('errors.partials.storefront-error', [
        'code' => 419,
        'icon' => 'fas fa-clock-rotate-left',
        'heading' => 'Phiên làm việc đã hết hạn',
        'description' => 'Biểu mẫu đã quá thời gian bảo mật CSRF. Vui lòng quay lại trang trước, tải lại trang và thực hiện lại thao tác.',
    ])
@endsection
