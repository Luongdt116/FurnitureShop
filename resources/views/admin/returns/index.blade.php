@extends('layouts.admin')

@section('title', 'Yêu cầu đổi trả')

@section('content')
@php
    $returnVariants = ['requested' => 'warning', 'approved' => 'primary', 'received' => 'gold', 'inspected' => 'gold', 'completed' => 'success', 'rejected' => 'danger', 'cancelled' => 'danger'];
@endphp
<section class="admin-orders-page" id="admin-order-return-page">
    <div class="admin-page-heading">
        <div>
            <span class="section-eyebrow">Bán hàng & dịch vụ</span>
            <h1 class="admin-page-title">Đổi trả và hoàn tiền</h1>
            <p class="text-muted mb-0">Theo dõi mọi yêu cầu của khách và cập nhật tiến độ xử lý tại đây.</p>
        </div>
    </div>

    <nav class="admin-order-tabs" aria-label="Quản lý đơn hàng và đổi trả" id="admin-order-tabs">
        <a href="{{ route('admin.orders.index') }}" class="admin-order-tab" id="admin-order-tab-orders"><i class="fas fa-receipt"></i> Đơn hàng</a>
        <a href="{{ route('admin.returns.index') }}" class="admin-order-tab active" id="admin-order-tab-returns" aria-current="page"><i class="fas fa-arrow-rotate-left"></i> Đổi trả / Hoàn tiền</a>
    </nav>

    <div class="admin-card mb-4" id="admin-order-return-filters-card">
        <form action="{{ route('admin.returns.index') }}" method="GET" class="admin-order-filter-form" id="admin-order-return-filter-form">
            <div class="admin-filter-field admin-filter-search"><label for="admin-order-return-search">Tìm kiếm</label><input type="search" name="q" id="admin-order-return-search" class="form-control form-input" value="{{ $filters['q'] ?? '' }}" placeholder="Mã yêu cầu, mã đơn, khách hàng"></div>
            <div class="admin-filter-field"><label for="admin-order-return-status">Trạng thái yêu cầu</label><select name="status" id="admin-order-return-status" class="form-select form-input"><option value="">Tất cả trạng thái</option>@foreach ($returnStatusLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="admin-filter-field"><label for="admin-order-return-type">Hình thức</label><select name="return_type" id="admin-order-return-type" class="form-select form-input"><option value="">Đổi hoặc hoàn tiền</option><option value="exchange" @selected(($filters['return_type'] ?? '') === 'exchange')>Đổi sản phẩm</option><option value="refund" @selected(($filters['return_type'] ?? '') === 'refund')>Hoàn tiền</option></select></div>
            <div class="admin-filter-field"><label for="admin-order-return-from">Từ ngày</label><input type="date" name="from" id="admin-order-return-from" class="form-control form-input" value="{{ $filters['from'] ?? '' }}"></div>
            <div class="admin-filter-field"><label for="admin-order-return-to">Đến ngày</label><input type="date" name="to" id="admin-order-return-to" class="form-control form-input" value="{{ $filters['to'] ?? '' }}"></div>
            <div class="admin-order-filter-actions"><button type="submit" class="btn btn-primary"><i class="fas fa-magnifying-glass"></i> Lọc yêu cầu</button><a href="{{ route('admin.returns.index') }}" class="btn btn-ghost">Xóa lọc</a></div>
        </form>
    </div>

    <div class="admin-card" id="admin-order-return-list-card">
        <div class="table-toolbar"><div><strong>{{ $returnRequests->total() }}</strong> yêu cầu đổi trả / hoàn tiền</div><span class="text-muted small">Trang {{ $returnRequests->currentPage() }} / {{ max(1, $returnRequests->lastPage()) }}</span></div>
        <div class="admin-return-list">
            @forelse ($returnRequests as $returnRequest)
                @php($availableStatuses = $returnTransitions[$returnRequest->status] ?? [])
                @php($order = $returnRequest->order)
                <article class="admin-return-work-item" id="admin-order-return-{{ $returnRequest->id }}">
                    <div class="admin-return-work-summary">
                        <div class="admin-return-heading"><div><strong>{{ $returnRequest->return_code }}</strong><small>{{ $returnRequest->requested_at?->format('d/m/Y H:i') }} · Đơn <a href="{{ route('admin.orders.show', $order) }}">{{ $order?->order_code ?? '—' }}</a></small></div><x-badge :variant="$returnVariants[$returnRequest->status] ?? 'primary'">{{ $returnStatusLabels[$returnRequest->status] ?? $returnRequest->status }}</x-badge></div>
                        <div class="admin-return-work-meta">
                            <p><strong>Khách:</strong> {{ $returnRequest->user?->name ?? $order?->recipient_name ?? '—' }} <span class="text-muted">{{ $returnRequest->user?->email }}</span></p>
                            <p><strong>Hình thức:</strong> {{ $returnRequest->return_type === 'exchange' ? 'Đổi sản phẩm' : 'Hoàn tiền' }} · <strong>Đơn hàng:</strong> {{ number_format((float) ($order?->total ?? 0), 0, ',', '.') }}₫</p>
                            <p><strong>Lý do:</strong> {{ $returnRequest->reason }}</p>
                        </div>
                        <ul class="admin-return-items">@foreach ($returnRequest->items as $requestItem)<li>{{ $requestItem->orderItem?->product_name ?? 'Sản phẩm trong đơn' }} × {{ $requestItem->quantity }} @if($requestItem->reason) · {{ $requestItem->reason }} @endif</li>@endforeach</ul>
                        <div class="admin-return-work-links">
                            @if ($order && $returnRequest->evidence_image)<a href="{{ route('orders.returns.evidence', [$order, $returnRequest]) }}" target="_blank" rel="noopener"><i class="fas fa-image"></i> Xem ảnh bằng chứng</a>@endif
                            @if ($returnRequest->admin_note)<span><strong>Phản hồi:</strong> {{ $returnRequest->admin_note }}</span>@endif
                            @if ($returnRequest->reject_reason)<span class="text-danger"><strong>Lý do từ chối:</strong> {{ $returnRequest->reject_reason }}</span>@endif
                            @if ($returnRequest->return_type === 'refund' && $returnRequest->status === 'completed' && $returnRequest->refund_amount !== null)<span class="admin-refund-amount"><strong>Đã hoàn:</strong> {{ number_format((float) $returnRequest->refund_amount, 0, ',', '.') }}₫</span>@endif
                        </div>
                    </div>
                    @if ($availableStatuses)
                        <form action="{{ route('admin.returns.update', $returnRequest) }}" method="POST" class="admin-return-work-form" id="admin-order-return-form-{{ $returnRequest->id }}">
                            @csrf
                            @method('PATCH')
                            <div class="admin-filter-field"><label for="admin-order-return-next-{{ $returnRequest->id }}">Bước tiếp theo</label><select name="status" id="admin-order-return-next-{{ $returnRequest->id }}" class="form-select form-input" required><option value="">Chọn trạng thái</option>@foreach ($availableStatuses as $nextStatus)<option value="{{ $nextStatus }}">{{ $returnStatusLabels[$nextStatus] ?? $nextStatus }}</option>@endforeach</select></div>
                            <div class="admin-filter-field"><label for="admin-order-return-refund-{{ $returnRequest->id }}">Số tiền hoàn</label><input type="number" name="refund_amount" id="admin-order-return-refund-{{ $returnRequest->id }}" class="form-control form-input" min="0" step="0.01" placeholder="Áp dụng khi hoàn tiền"></div>
                            <div class="admin-filter-field"><label for="admin-order-return-reject-{{ $returnRequest->id }}">Lý do từ chối</label><input type="text" name="reject_reason" id="admin-order-return-reject-{{ $returnRequest->id }}" class="form-control form-input" maxlength="5000"></div>
                            <div class="admin-filter-field admin-return-work-note"><label for="admin-order-return-note-{{ $returnRequest->id }}">Phản hồi khách hàng</label><textarea name="admin_note" id="admin-order-return-note-{{ $returnRequest->id }}" class="form-control form-textarea" rows="2">{{ $returnRequest->admin_note }}</textarea></div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-floppy-disk"></i> Cập nhật</button>
                        </form>
                    @else
                        <div class="admin-return-closed"><i class="fas fa-circle-check"></i> Yêu cầu đã kết thúc xử lý</div>
                    @endif
                </article>
            @empty
                <div class="admin-return-empty" id="admin-order-return-empty"><i class="fas fa-box-open"></i><h2>Chưa có yêu cầu phù hợp</h2><p class="text-muted mb-0">Yêu cầu đang chờ và các yêu cầu đã xử lý sẽ được tổng hợp tại tab này.</p></div>
            @endforelse
        </div>
        @if ($returnRequests->hasPages())<div class="admin-table-pagination" id="admin-order-return-pagination">{{ $returnRequests->links('pagination::bootstrap-5') }}</div>@endif
    </div>
</section>
@endsection
