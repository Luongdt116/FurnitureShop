@extends('layouts.storefront')

@section('title', 'Tra cứu đơn hàng - AURA LIVING')

@section('content')
<section class="orders-page section-padding" id="orders-lookup-page">
    <div class="container">
        <div class="section-heading mb-4">
            <span class="section-eyebrow">Hỗ trợ đơn hàng</span>
            <h1 class="section-title mb-2" id="orders-lookup-title">Tra cứu đơn hàng</h1>
            <p class="text-muted">Nhập mã đơn cùng số điện thoại hoặc email đã dùng khi đặt hàng.</p>
        </div>

        <section class="order-detail-panel mb-4" aria-labelledby="orders-lookup-form-title">
            <h2 class="h5" id="orders-lookup-form-title">Xác minh đơn hàng</h2>
            @error('lookup')
                <div class="alert alert-danger" role="alert" id="orders-lookup-error">{{ $message }}</div>
            @enderror
            <form action="{{ route('orders.lookup.verify') }}" method="POST" id="orders-lookup-form">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="orders-lookup-code">Mã đơn hàng</label>
                        <input class="form-control form-input" type="text" name="order_code" id="orders-lookup-code"
                               value="{{ old('order_code') }}" maxlength="30" autocomplete="off" required>
                        @error('order_code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="orders-lookup-contact">Số điện thoại hoặc email</label>
                        <input class="form-control form-input" type="text" name="contact" id="orders-lookup-contact"
                               maxlength="255" autocomplete="off" required>
                        @error('contact')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-accent w-100" type="submit" id="orders-lookup-submit">Tra cứu</button>
                    </div>
                </div>
            </form>
        </section>

        @if ($order)
            <section class="order-detail-panel" id="orders-lookup-result" aria-labelledby="orders-lookup-result-title">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <span class="section-eyebrow">Kết quả tra cứu đã xác minh</span>
                        <h2 class="h4 mb-1" id="orders-lookup-result-title">{{ $order->order_code }}</h2>
                        <span class="text-muted">Đặt ngày {{ $order->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</span>
                    </div>
                    <x-badge :variant="$order->status === 'cancelled' ? 'danger' : ($order->status === 'delivered' ? 'success' : 'warning')" id="orders-lookup-status">
                        {{ $statusLabels[$order->status] ?? 'Đang được cập nhật' }}
                    </x-badge>
                </div>

                <div class="tracking-summary mb-4" id="orders-lookup-shipping">
                    <div><span>Số điện thoại</span><strong>{{ $maskedPhone }}</strong></div>
                    <div><span>Địa chỉ giao hàng</span><strong>{{ $maskedAddress }}</strong></div>
                    @if ($order->shipping_carrier)<div><span>Đơn vị vận chuyển</span><strong>{{ $order->shipping_carrier }}</strong></div>@endif
                    @if ($order->tracking_code)<div><span>Mã vận đơn</span><strong>{{ $order->tracking_code }}</strong></div>@endif
                    @if ($order->estimated_delivery_date)<div><span>Dự kiến giao</span><strong>{{ $order->estimated_delivery_date->format('d/m/Y') }}</strong></div>@endif
                </div>

                <h3 class="h5">Sản phẩm trong đơn</h3>
                <div class="order-detail-items mb-4" id="orders-lookup-items">
                    @foreach ($order->items as $item)
                        <article class="order-detail-item" id="orders-lookup-item-{{ $item->id }}">
                            @if ($item->product_image)
                                @php
                                    $image = $item->product_image;
                                    $imageUrl = \Illuminate\Support\Str::startsWith($image, ['http://', 'https://', '/'])
                                        ? $image
                                        : \Illuminate\Support\Facades\Storage::url($image);
                                @endphp
                                <img src="{{ $imageUrl }}" alt="{{ $item->product_name }}" class="order-detail-item-image" loading="lazy">
                            @else
                                <div class="order-detail-item-image order-item-thumb-empty" aria-hidden="true"><i class="fas fa-couch"></i></div>
                            @endif
                            <div class="order-detail-item-info">
                                <h4>{{ $item->product_name }}</h4>
                                @if ($item->sku)<span class="text-muted small">Mã SP: {{ $item->sku }}</span>@endif
                                <span class="text-muted small">Số lượng: {{ $item->quantity }}</span>
                            </div>
                            <div class="order-detail-item-total">
                                <span>Đơn giá: {{ number_format((float) $item->unit_price, 0, ',', '.') }}₫</span>
                                <strong>{{ number_format((float) $item->line_total, 0, ',', '.') }}₫</strong>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4" id="orders-lookup-total">
                    <span>Tổng giá trị đơn hàng</span>
                    <strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong>
                </div>

                <h3 class="h5">Lịch sử trạng thái</h3>
                @if ($order->statusHistories->isNotEmpty())
                    <ol class="tracking-history-list" id="orders-lookup-history">
                        @foreach ($order->statusHistories as $history)
                            <li class="tracking-history-item" id="orders-lookup-history-{{ $history->id }}">
                                <span class="tracking-history-marker"></span>
                                <div class="tracking-history-content">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <strong>{{ $statusLabels[$history->to_status] ?? 'Đang được cập nhật' }}</strong>
                                        <time datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</time>
                                    </div>
                                    <p class="mb-0 text-muted small">
                                        @if ($history->changedBy)
                                            Cập nhật bởi {{ $history->changedBy->name }}
                                        @elseif ($history->actor_type === 'system')
                                            Cập nhật tự động bởi hệ thống
                                        @elseif ($history->actor_type === 'customer')
                                            Cập nhật bởi khách hàng
                                        @else
                                            Cập nhật bởi cửa hàng
                                        @endif
                                        @if ($history->reason) · {{ $history->reason }} @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-muted mb-0" id="orders-lookup-history-empty">Chưa có cập nhật trạng thái nào.</p>
                @endif
            </section>
        @endif
    </div>
</section>
@endsection
