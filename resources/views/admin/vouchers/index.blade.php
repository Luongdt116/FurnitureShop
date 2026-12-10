@extends('layouts.admin')

@section('title', 'Quản lý mã giảm giá & Voucher')

@section('content')
<section class="admin-view-panel active" id="admin-vouchers-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="text-uppercase fw-bold small" style="color: var(--accent); letter-spacing: 0.08em;">Khuyến mãi & kích cầu</span>
            <h2 class="h4 font-heading fw-bold mb-1">Quản lý Mã giảm giá (Coupons)</h2>
            <p class="text-muted small mb-0">Thiết lập mã ưu đãi theo phần trăm hoặc số tiền cố định, giới hạn lượt dùng và thời gian hiệu lực.</p>
        </div>
        @if($editingCoupon)
            <a href="{{ route('admin.vouchers.index') }}" class="btn btn-outline btn-sm">
                <i class="fas fa-plus me-1"></i> Chuyển sang tạo mã mới
            </a>
        @endif
    </div>

    <div class="row g-4">
        {{-- Create / Edit Coupon Form --}}
        <div class="col-lg-4">
            <div class="admin-card p-4" id="admin-voucher-form-card">
                <h3 class="h6 font-heading fw-bold mb-3">
                    <i class="fas fa-ticket-simple me-2" style="color: var(--accent);"></i>
                    {{ $editingCoupon ? 'Cập nhật mã: ' . $editingCoupon->code : 'Phát hành mã giảm giá mới' }}
                </h3>

                <form action="{{ $editingCoupon ? route('admin.vouchers.update', $editingCoupon) : route('admin.vouchers.store') }}"
                      method="POST"
                      id="admin-voucher-form">
                    @csrf
                    @if($editingCoupon)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="coupon-code" class="form-label">Mã ưu đãi (tự động viết hoa) <span class="required">*</span></label>
                        <input type="text" id="coupon-code" name="code" class="form-control form-input"
                               value="{{ old('code', $editingCoupon?->code) }}" required maxlength="50"
                               placeholder="AURA10">
                    </div>

                    <div class="mb-3">
                        <label for="coupon-desc" class="form-label">Mô tả chương trình</label>
                        <input type="text" id="coupon-desc" name="description" class="form-control form-input"
                               value="{{ old('description', $editingCoupon?->description) }}" maxlength="255"
                               placeholder="Ưu đãi khách hàng mới giảm 10%">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="coupon-type" class="form-label">Loại giảm <span class="required">*</span></label>
                            <select id="coupon-type" name="discount_type" class="form-select form-input" required>
                                <option value="percent" @selected(old('discount_type', $editingCoupon?->discount_type) === 'percent')>Theo %</option>
                                <option value="fixed" @selected(old('discount_type', $editingCoupon?->discount_type) === 'fixed')>Số tiền cố định (₫)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="coupon-val" class="form-label">Giá trị giảm <span class="required">*</span></label>
                            <input type="number" id="coupon-val" name="discount_value" class="form-control form-input"
                                   value="{{ old('discount_value', $editingCoupon !== null ? (float) $editingCoupon->discount_value : 10) }}"
                                   min="0.01" step="0.01" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="coupon-max" class="form-label">Giảm tối đa (₫)</label>
                            <input type="number" id="coupon-max" name="max_discount" class="form-control form-input"
                                   value="{{ old('max_discount', $editingCoupon?->max_discount !== null ? (float) $editingCoupon->max_discount : '') }}"
                                   min="0" step="1000" placeholder="Không giới hạn">
                        </div>
                        <div class="col-6">
                            <label for="coupon-min" class="form-label">Đơn tối thiểu (₫)</label>
                            <input type="number" id="coupon-min" name="min_order_amount" class="form-control form-input"
                                   value="{{ old('min_order_amount', $editingCoupon !== null ? (float) $editingCoupon->min_order_amount : 0) }}"
                                   min="0" step="1000">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="coupon-starts" class="form-label">Bắt đầu hiệu lực</label>
                            <input type="datetime-local" id="coupon-starts" name="starts_at" class="form-control form-input"
                                   value="{{ old('starts_at', $editingCoupon?->starts_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-6">
                            <label for="coupon-ends" class="form-label">Hết hạn</label>
                            <input type="datetime-local" id="coupon-ends" name="ends_at" class="form-control form-input"
                                   value="{{ old('ends_at', $editingCoupon?->ends_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="coupon-limit" class="form-label">Giới hạn tổng lượt dùng</label>
                        <input type="number" id="coupon-limit" name="usage_limit" class="form-control form-input"
                               value="{{ old('usage_limit', $editingCoupon?->usage_limit) }}" min="1"
                               placeholder="Để trống nếu không giới hạn">
                    </div>

                    <div class="mb-4">
                        <input type="hidden" name="is_active" value="0">
                        <label class="d-flex align-items-center gap-2" style="cursor: pointer;">
                            <input type="checkbox" name="is_active" value="1"
                                   @checked((bool) old('is_active', $editingCoupon ? $editingCoupon->is_active : true))>
                            <span class="fw-semibold small">Kích hoạt cho phép sử dụng</span>
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill" id="admin-voucher-submit">
                            <i class="fas fa-floppy-disk"></i> {{ $editingCoupon ? 'Cập nhật mã' : 'Phát hành mã' }}
                        </button>
                        @if($editingCoupon)
                            <a href="{{ route('admin.vouchers.index') }}" class="btn btn-outline">Hủy</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Coupons Table --}}
        <div class="col-lg-8">
            <div class="admin-card" id="admin-vouchers-table-card">
                <div class="table-toolbar flex-wrap">
                    <strong>{{ $coupons->total() }} mã giảm giá</strong>
                    <form action="{{ route('admin.vouchers.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm"
                               style="width: 200px;" placeholder="Tìm mã hoặc mô tả...">
                        <select name="status" class="form-select form-select-sm" style="width: 150px;">
                            <option value="">Tất cả trạng thái</option>
                            <option value="active" @selected($status === 'active')>Đang kích hoạt</option>
                            <option value="inactive" @selected($status === 'inactive')>Đã tạm ngưng</option>
                        </select>
                        <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-filter"></i> Lọc</button>
                        @if($search !== '' || $status !== '')
                            <a href="{{ route('admin.vouchers.index') }}" class="btn btn-ghost btn-sm">Xóa lọc</a>
                        @endif
                    </form>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table" id="admin-vouchers-table">
                        <thead>
                            <tr>
                                <th>Mã Code</th>
                                <th>Mức giảm</th>
                                <th>Đơn tối thiểu</th>
                                <th>Lượt dùng</th>
                                <th>Thời hạn</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($coupons as $coupon)
                                <tr id="admin-voucher-row-{{ $coupon->id }}">
                                    <td>
                                        <strong style="color: var(--primary);">{{ $coupon->code }}</strong>
                                        @if($coupon->description)
                                            <small class="d-block text-muted text-truncate" style="max-width: 200px;">{{ $coupon->description }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($coupon->discount_type === 'percent')
                                            <x-badge variant="gold">-{{ rtrim(rtrim(number_format((float) $coupon->discount_value, 2, '.', ''), '0'), '.') }}%</x-badge>
                                            @if($coupon->max_discount !== null)
                                                <small class="d-block text-muted">Tối đa {{ number_format((float) $coupon->max_discount, 0, ',', '.') }}₫</small>
                                            @endif
                                        @else
                                            <x-badge variant="primary">-{{ number_format((float) $coupon->discount_value, 0, ',', '.') }}₫</x-badge>
                                        @endif
                                    </td>
                                    <td>{{ number_format((float) $coupon->min_order_amount, 0, ',', '.') }}₫</td>
                                    <td>
                                        <strong>{{ $coupon->used_count }}</strong> / {{ $coupon->usage_limit ?? '∞' }}
                                    </td>
                                    <td class="small text-muted">
                                        @if($coupon->starts_at || $coupon->ends_at)
                                            {{ $coupon->starts_at?->format('d/m/Y') ?? 'Ngay' }} &rarr; {{ $coupon->ends_at?->format('d/m/Y') ?? 'Không hạn' }}
                                        @else
                                            Không giới hạn
                                        @endif
                                    </td>
                                    <td>
                                        <x-badge :variant="$coupon->is_active ? 'success' : 'danger'">
                                            {{ $coupon->is_active ? 'Kích hoạt' : 'Tạm ngưng' }}
                                        </x-badge>
                                    </td>
                                    <td>
                                        <div class="table-action-btns justify-content-end">
                                            <a href="{{ route('admin.vouchers.edit', $coupon) }}" class="tbl-btn" title="Chỉnh sửa mã">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <form action="{{ route('admin.vouchers.destroy', $coupon) }}" method="POST" class="d-inline m-0"
                                                  onsubmit="return confirm('Xác nhận xóa mã giảm giá này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tbl-btn tbl-btn-delete border-0" title="Xóa mã giảm giá">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">Chưa có mã giảm giá nào được tạo.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($coupons->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $coupons->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
