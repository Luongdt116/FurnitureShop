@extends('layouts.admin')

@section('title', 'Quản lý sản phẩm nội thất')

@section('content')
<section class="admin-view-panel active" id="admin-products-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="text-uppercase fw-bold small" style="color: var(--accent); letter-spacing: 0.08em;">Quản trị nội thất</span>
            <h2 class="h4 font-heading fw-bold mb-1">Danh sách sản phẩm & tồn kho</h2>
            <p class="text-muted small mb-0">Quản lý thông số kỹ thuật, hình ảnh trưng bày, giá bán và điều chỉnh tồn kho có ghi nhận biến động.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary" id="admin-product-create-btn">
            <i class="fas fa-plus"></i> Thêm sản phẩm mới
        </a>
    </div>

    <div class="admin-card mb-4 p-3">
        <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-end" id="admin-product-filter-form">
            <div class="col-md-4">
                <label for="prod-filter-q" class="form-label small mb-1">Tìm kiếm</label>
                <input type="search" id="prod-filter-q" name="q" value="{{ $search }}" class="form-control form-input"
                       placeholder="Tên sản phẩm hoặc mã SKU...">
            </div>
            <div class="col-md-3">
                <label for="prod-filter-cat" class="form-label small mb-1">Danh mục</label>
                <select id="prod-filter-cat" name="category_id" class="form-select form-input">
                    <option value="0">Tất cả danh mục</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === (int) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="prod-filter-status" class="form-label small mb-1">Trạng thái</label>
                <select id="prod-filter-status" name="status" class="form-select form-input">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active" @selected($status === 'active')>Đang kinh doanh</option>
                    <option value="inactive" @selected($status === 'inactive')>Ngừng kinh doanh (Ẩn)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline flex-fill"><i class="fas fa-filter"></i> Lọc</button>
                @if($search !== '' || $categoryId > 0 || $status !== '')
                    <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">Xóa</a>
                @endif
            </div>
        </form>
    </div>

    <div class="admin-card" id="admin-products-table-card">
        <div class="table-toolbar">
            <strong>{{ $products->total() }} sản phẩm</strong>
            <span class="text-muted small">Phân trang 15 sản phẩm / trang</span>
        </div>

        <div class="data-table-wrap">
            <table class="data-table" id="admin-products-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Danh mục</th>
                        <th class="text-end">Giá niêm yết</th>
                        <th class="text-center">Giảm giá</th>
                        <th class="text-center">Tồn kho</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr id="admin-product-row-{{ $product->id }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if($product->primaryImage)
                                        <img src="{{ asset($product->primaryImage->path) }}" alt="{{ $product->name }}" class="table-thumb" loading="lazy">
                                    @else
                                        <div class="table-thumb d-inline-flex align-items-center justify-content-center text-muted">
                                            <i class="fas fa-couch"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $product->name }}</strong>
                                        <small class="d-block text-muted">SKU: <code>{{ $product->sku }}</code></small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $product->price, 0, ',', '.') }}₫</td>
                            <td class="text-center">
                                @if($product->discount_percent > 0)
                                    <x-badge variant="gold">-{{ $product->discount_percent }}%</x-badge>
                                @else
                                    <span class="text-muted small">0%</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <strong class="{{ $product->stock <= 5 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($product->stock) }}
                                </strong>
                            </td>
                            <td>
                                <x-badge :variant="$product->is_active ? 'success' : 'danger'">
                                    {{ $product->is_active ? 'Đang bán' : 'Đang ẩn' }}
                                </x-badge>
                            </td>
                            <td>
                                <div class="table-action-btns justify-content-end">
                                    <a href="{{ route('product.detail', $product->slug) }}" target="_blank" class="tbl-btn" title="Xem trên Storefront">
                                        <i class="fas fa-up-right-from-square"></i>
                                    </a>
                                    <a href="{{ route('admin.products.edit', $product) }}" class="tbl-btn" title="Chỉnh sửa sản phẩm">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline m-0"
                                          onsubmit="return confirm('Xác nhận xóa / ngừng kinh doanh sản phẩm này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tbl-btn tbl-btn-delete border-0" title="Xóa / Ẩn sản phẩm">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">Không tìm thấy sản phẩm nào phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</section>
@endsection
