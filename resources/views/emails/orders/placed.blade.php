<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Xác nhận đơn hàng {{ $order->order_code }}</title>
</head>
<body>
    <h1>Cảm ơn bạn đã đặt hàng tại AURA LIVING</h1>
    <p>Xin chào {{ $order->recipient_name }}, đơn hàng <strong>{{ $order->order_code }}</strong> đã được ghi nhận.</p>
    <p>Địa chỉ giao hàng: {{ $order->address }}</p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->product_name }} — {{ $item->quantity }} × {{ \App\Support\Money::formatVnd(\App\Support\Money::toMinorUnits($item->unit_price)) }}₫</li>
        @endforeach
    </ul>
    <p>Tổng cộng: <strong>{{ \App\Support\Money::formatVnd(\App\Support\Money::toMinorUnits($order->total)) }}₫</strong></p>
    @if ($order->payment_method !== 'cod' && $order->payment_expires_at)
        <p>Vui lòng thanh toán trước {{ $order->payment_expires_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}.</p>
    @endif
</body>
</html>
