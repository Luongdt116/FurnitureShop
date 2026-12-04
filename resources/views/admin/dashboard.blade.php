@extends('layouts.admin')

@section('title', 'Bảng Điều Khiển & Thống Kê Kinh Doanh')

@section('content')
<section id="adminView-dashboard" class="admin-view-panel active">
    {{-- 4 KPI Summary Cards --}}
    <div class="kpi-grid" id="admin-kpi-grid">
        <div class="kpi-card" id="admin-kpi-revenue">
            <div>
                <div class="kpi-label">Tổng Doanh Thu Đã Hoàn Thành</div>
                <div id="admin-kpi-total-revenue" class="kpi-val">{{ number_format($kpi['net_revenue'], 0, ',', '.') }}₫</div>
                <div class="kpi-trend trend-up">
                    <i class="fas fa-arrow-trend-up"></i> Gộp: {{ number_format($kpi['gross_revenue'], 0, ',', '.') }}₫
                </div>
            </div>
            <div class="kpi-icon-wrap"><i class="fas fa-sack-dollar"></i></div>
        </div>

        <div class="kpi-card" id="admin-kpi-orders">
            <div>
                <div class="kpi-label">Tổng Số Đơn Hàng</div>
                <div id="admin-kpi-total-orders" class="kpi-val">{{ $kpi['total_orders_count'] }} đơn</div>
                <div class="kpi-trend trend-up">
                    <i class="fas fa-arrow-trend-up"></i> {{ $kpi['delivered_orders_count'] }} đơn hoàn thành
                </div>
            </div>
            <div class="kpi-icon-wrap" style="color: var(--status-info);"><i class="fas fa-dolly"></i></div>
        </div>

        <div class="kpi-card" id="admin-kpi-users">
            <div>
                <div class="kpi-label">Khách Hàng Thành Viên</div>
                <div id="admin-kpi-total-users" class="kpi-val">{{ $customerCount }} người</div>
                <div class="kpi-trend trend-up">
                    <i class="fas fa-user-plus"></i> Tài khoản hoạt động
                </div>
            </div>
            <div class="kpi-icon-wrap" style="color: var(--status-success);"><i class="fas fa-users"></i></div>
        </div>

        <div class="kpi-card" id="admin-kpi-returns">
            <div>
                <div class="kpi-label">Tỷ Lệ Đổi Trả / Hoàn Hàng</div>
                <div id="admin-kpi-return-rate" class="kpi-val">{{ $kpi['return_rate'] }}%</div>
                <div class="kpi-trend trend-up" style="color: var(--status-success);">
                    <i class="fas fa-shield-halved"></i> {{ $kpi['refunded_orders_count'] }} hoàn tiền &bull; {{ $kpi['exchange_orders_count'] }} đổi hàng
                </div>
            </div>
            <div class="kpi-icon-wrap" style="color: #8b5cf6;"><i class="fas fa-shield-halved"></i></div>
        </div>
    </div>

    {{-- Charts Section --}}
    <div class="charts-grid" id="admin-charts-grid">
        {{-- Left Chart: 6-Month Revenue Bar Chart --}}
        <div class="chart-card" id="admin-chart-revenue">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title">Tăng Trưởng Doanh Thu 6 Tháng Gần Nhất (Triệu VNĐ)</h3>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">
                        Doanh thu thực tế đã hoàn thành và đối soát thanh toán
                    </div>
                </div>
                <a href="{{ route('admin.reports.revenue') }}" class="badge badge-gold text-decoration-none" title="Xem báo cáo chi tiết">
                    <i class="fas fa-circle-check"></i> Cập nhật thời gian thực
                </a>
            </div>

            <div style="width: 100%; overflow-x: auto;">
                <svg id="admin-revenue-chart-svg" width="100%" height="230" viewBox="0 0 540 230" preserveAspectRatio="xMidYMid meet">
                    <line x1="30" y1="190" x2="520" y2="190" stroke="#e2dbcf" stroke-width="1"/>
                    <line x1="30" y1="110" x2="520" y2="110" stroke="#f0ebe1" stroke-dasharray="4"/>
                    <line x1="30" y1="30" x2="520" y2="30" stroke="#f0ebe1" stroke-dasharray="4"/>

                    @php
                        $peakRevenue = collect($revenueTrend)->max('net_revenue') ?? 0;
                        $maxVal = max(200000000, $peakRevenue);
                    @endphp

                    @foreach($revenueTrend as $idx => $m)
                        @php
                            $val = (float) ($m['net_revenue'] ?? 0);
                            $valMillions = round($val / 1000000);
                            $height = $val > 0 ? max(8, ($val / $maxVal) * 160) : 4;
                            $x = 50 + ($idx * 80);
                            $y = 190 - $height;
                        @endphp
                        <g class="chart-bar-group" style="cursor: pointer;">
                            <rect x="{{ $x }}" y="{{ $y }}" width="42" height="{{ $height }}" rx="6" fill="#c89b53" opacity="0.85">
                                <title>{{ $m['full_label'] ?? $m['label'] }}: {{ number_format($val, 0, ',', '.') }}₫</title>
                            </rect>
                            <text x="{{ $x + 21 }}" y="210" text-anchor="middle" fill="#78716c" font-size="12" font-family="sans-serif">
                                {{ $m['label'] }}
                            </text>
                            <text x="{{ $x + 21 }}" y="{{ $y - 8 }}" text-anchor="middle" fill="#1c1917" font-weight="700" font-size="11" font-family="sans-serif">
                                {{ $valMillions }}tr
                            </text>
                        </g>
                    @endforeach
                </svg>
            </div>
        </div>

        {{-- Right Chart: Category Share --}}
        <div class="chart-card" id="admin-chart-categories">
            <div class="chart-header">
                <h3 class="chart-title">Cơ Cấu Danh Mục</h3>
            </div>
            <div style="display: flex; flex-direction: column; gap: 14px; padding-top: 10px;" id="admin-category-breakdown-list">
                @php
                    $catColors = ['var(--accent)', '#3b82f6', '#10b981', '#8b5cf6', '#ec4899'];
                @endphp
                @foreach($categoryBreakdown as $cIdx => $cat)
                    @php $color = $catColors[$cIdx % count($catColors)]; @endphp
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.86rem; margin-bottom: 6px;">
                            <span>{{ $cat->name }}</span>
                            <strong>{{ $cat->percentage }}%</strong>
                        </div>
                        <div style="height: 8px; background: #eee; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $cat->percentage }}%; height: 100%; background: {{ $color }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Recent Orders in Dashboard --}}
    <div class="admin-card" style="margin-bottom: 30px;" id="admin-recent-orders-card">
        <div class="table-toolbar">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">Đơn Hàng Gần Đây Cần Xử Lý</h3>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm" id="admin-btn-all-orders">
                Xem tất cả đơn hàng &rarr;
            </a>
        </div>
        <div class="data-table-wrap">
            <table class="data-table" id="admin-recent-orders-table">
                <thead>
                    <tr>
                        <th>Mã Đơn</th>
                        <th>Khách Hàng</th>
                        <th>Sản Phẩm</th>
                        <th>Tổng Tiền</th>
                        <th>Trạng Thái</th>
                        <th>Ngày Tạo</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody id="admin-recent-orders-tbody">
                    @forelse($recentOrders->take(5) as $order)
                        @php
                            $isModel = $order instanceof \App\Models\Order;
                            $orderId = is_array($order) ? ($order['id'] ?? null) : ($order->id ?? null);
                            $code = is_array($order) ? $order['order_code'] : $order->order_code;
                            $name = is_array($order) ? $order['recipient_name'] : ($order->recipient_name ?? $order->user?->name ?? 'Khách hàng');
                            $total = is_array($order) ? $order['total'] : $order->total;
                            $st = is_array($order) ? $order['status'] : $order->status;
                            $rawDate = is_array($order) ? ($order['created_at'] ?? '') : ($order->created_at ?? '');
                            $date = $rawDate instanceof \DateTimeInterface ? $rawDate->format('d/m/Y H:i') : (string) $rawDate;
                            $itemCount = $isModel && $order->relationLoaded('items') ? $order->items->count() : 1;
                            $detailUrl = ($isModel && $orderId) ? route('admin.orders.show', $orderId) : route('admin.orders.index');
                        @endphp
                        <tr>
                            <td><strong>#{{ $code }}</strong></td>
                            <td>{{ $name }}</td>
                            <td>{{ $itemCount }} món</td>
                            <td><strong>{{ number_format($total, 0, ',', '.') }}₫</strong></td>
                            <td>
                                @if($st === 'delivered' || $st === 'completed')
                                    <span class="badge badge-success">Hoàn thành</span>
                                @elseif($st === 'shipping')
                                    <span class="badge badge-info">Đang giao hàng</span>
                                @elseif($st === 'preparing' || $st === 'awaiting_shipment' || $st === 'pending')
                                    <span class="badge badge-warning">Đang xử lý</span>
                                @elseif($st === 'cancelled')
                                    <span class="badge badge-danger">Đã huỷ</span>
                                @else
                                    <span class="badge badge-secondary">{{ $st }}</span>
                                @endif
                            </td>
                            <td>{{ $date }}</td>
                            <td>
                                <a href="{{ $detailUrl }}" class="tbl-btn" title="Xem chi tiết">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Chưa có đơn hàng nào được ghi nhận.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Top Selling Products in Dashboard --}}
    <div class="admin-card" id="admin-top-products-card">
        <div class="table-toolbar">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">Top Tuyệt Tác Nội Thất Bán Chạy Nhất</h3>
        </div>
        <div class="data-table-wrap">
            <table class="data-table" id="admin-top-products-table">
                <thead>
                    <tr>
                        <th>Sản Phẩm</th>
                        <th>Danh Mục</th>
                        <th>Giá Bán</th>
                        <th>Tồn Kho</th>
                        <th>Đánh Giá</th>
                    </tr>
                </thead>
                <tbody id="admin-top-products-tbody">
                    @forelse($topProducts as $prod)
                        @php
                            $primaryImg = $prod->images->firstWhere('is_primary', true) ?? $prod->images->first();
                            $thumbUrl = $primaryImg ? asset($primaryImg->path) : 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=200&q=80';
                            $avgRating = $prod->reviews_avg_rating ? number_format((float) $prod->reviews_avg_rating, 1) : '5.0';
                            $revCount = (int) ($prod->reviews_count ?? 0);
                        @endphp
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img class="table-thumb" src="{{ $thumbUrl }}" alt="{{ $prod->name }}">
                                    <div>
                                        <div style="font-weight: 700;">{{ $prod->name }}</div>
                                        <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $prod->sku }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $prod->category->name ?? 'Nội thất' }}</td>
                            <td><strong>{{ number_format($prod->final_price, 0, ',', '.') }}₫</strong></td>
                            <td>
                                <strong style="color: {{ $prod->stock > 5 ? 'var(--status-success)' : 'var(--status-danger)' }};">
                                    {{ $prod->stock }}
                                </strong> còn
                            </td>
                            <td>
                                <span style="color: #f59e0b;"><i class="fas fa-star"></i> {{ $avgRating }}</span> ({{ $revCount }})
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Chưa có dữ liệu sản phẩm.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
