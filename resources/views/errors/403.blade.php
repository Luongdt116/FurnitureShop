@extends('layouts.storefront')

@section('title', '403 - Không có quyền truy cập | AURA LIVING')

@section('content')
    @include('errors.partials.storefront-error', [
        'code' => 403,
        'icon' => 'fas fa-user-lock',
        'heading' => 'Bạn không có quyền truy cập trang này',
        'description' => 'Tài khoản hiện tại không đủ quyền hạn hoặc không sở hữu tài nguyên được yêu cầu. Vui lòng kiểm tra lại tài khoản đăng nhập.',
    ])
@endsection
