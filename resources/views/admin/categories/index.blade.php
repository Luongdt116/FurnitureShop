@extends('layouts.admin')

@section('title', 'Quản lý danh mục nội thất')

@section('content')
<section class="admin-view-panel active" id="admin-categories-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="text-uppercase fw-bold small" style="color: var(--accent); letter-spacing: 0.08em;">Quản trị nội thất</span>
            <h2 class="h4 font-heading fw-bold mb-1">Danh mục sản phẩm</h2>
            <p class="text-muted small mb-0">Tổ chức danh mục trưng bày, thứ tự hiển thị và trạng thái hoạt động trên Storefront.</p>
        </div>
        @if($editingCategory)
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline btn-sm">
                <i class="fas fa-plus me-1"></i> Chuyển sang tạo mới
            </a>
        @endif
    </div>

    <div class="row g-4">
        {{-- Create / Edit Form --}}
        <div class="col-lg-4">
            <div class="admin-card p-4" id="admin-category-form-card">
                <h3 class="h6 font-heading fw-bold mb-3">
                    <i class="fas {{ $editingCategory ? 'fa-pen-to-square' : 'fa-folder-plus' }} me-2" style="color: var(--accent);"></i>
                    {{ $editingCategory ? 'Cập nhật danh mục: ' . $editingCategory->name : 'Thêm danh mục mới' }}
                </h3>

                <form action="{{ $editingCategory ? route('admin.categories.update', $editingCategory) : route('admin.categories.store') }}"
                      method="POST"
                      id="admin-category-form">
                    @csrf
                    @if($editingCategory)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="cat-name" class="form-label">Tên danh mục <span class="required">*</span></label>
                        <input type="text" id="cat-name" name="name" class="form-control form-input"
                               value="{{ old('name', $editingCategory?->name) }}" required maxlength="150"
                               placeholder="Ví dụ: Nội Thất Phòng Khách">
                    </div>

                    <div class="mb-3">
                        <label for="cat-slug" class="form-label">Đường dẫn (Slug — để trống tự sinh)</label>
                        <input type="text" id="cat-slug" name="slug" class="form-control form-input"
                               value="{{ old('slug', $editingCategory?->slug) }}" maxlength="180"
                               placeholder="noi-that-phong-khach">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-7">
                            <label for="cat-image" class="form-label">Biểu tượng (FontAwesome)</label>
                            <input type="text" id="cat-image" name="image" class="form-control form-input"
                                   value="{{ old('image', $editingCategory?->image ?? 'fa-couch') }}" maxlength="500"
                                   placeholder="fa-couch">
                        </div>
                        <div class="col-5">
                            <label for="cat-sort" class="form-label">Thứ tự</label>
                            <input type="number" id="cat-sort" name="sort_order" class="form-control form-input"
                                   value="{{ old('sort_order', $editingCategory?->sort_order ?? 0) }}" min="0" max="9999">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="cat-desc" class="form-label">Mô tả ngắn</label>
                        <textarea id="cat-desc" name="description" class="form-control form-textarea" rows="3" maxlength="2000"
                                  placeholder="Mô tả phong cách và dòng sản phẩm thuộc danh mục...">{{ old('description', $editingCategory?->description) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <input type="hidden" name="is_active" value="0">
                        <label class="d-flex align-items-center gap-2" style="cursor: pointer;">
                            <input type="checkbox" name="is_active" value="1"
                                   @checked((bool) old('is_active', $editingCategory ? $editingCategory->is_active : true))>
                            <span class="fw-semibold small">Hiển thị danh mục trên Storefront</span>
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill" id="admin-category-submit">
                            <i class="fas fa-floppy-disk"></i> {{ $editingCategory ? 'Lưu thay đổi' : 'Tạo danh mục' }}
                        </button>
                        @if($editingCategory)
                            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Hủy</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Categories List --}}
        <div class="col-lg-8">
            <div class="admin-card" id="admin-categories-table-card">
                <div class="table-toolbar flex-wrap">
                    <strong>{{ $categories->total() }} danh mục</strong>
                    <form action="{{ route('admin.categories.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm"
                               style="width: 200px;" placeholder="Tìm tên hoặc slug...">
                        <select name="status" class="form-select form-select-sm" style="width: 150px;">
                            <option value="">Tất cả trạng thái</option>
                            <option value="active" @selected($status === 'active')>Đang hiển thị</option>
                            <option value="inactive" @selected($status === 'inactive')>Đang ẩn</option>
                        </select>
                        <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-filter"></i> Lọc</button>
                        @if($search !== '' || $status !== '')
                            <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost btn-sm">Xóa lọc</a>
                        @endif
                    </form>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table" id="admin-categories-table">
                        <thead>
                            <tr>
                                <th>Thứ tự</th>
                                <th>Danh mục</th>
                                <th>Slug</th>
                                <th class="text-center">Sản phẩm</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories as $category)
                                <tr id="admin-category-row-{{ $category->id }}">
                                    <td><span class="badge badge-secondary">#{{ $category->sort_order }}</span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded"
                                                  style="width: 34px; height: 34px; background: var(--bg-subtle); color: var(--accent);">
                                                <i class="fas {{ $category->image ?: 'fa-couch' }}"></i>
                                            </span>
                                            <div>
                                                <strong>{{ $category->name }}</strong>
                                                @if($category->description)
                                                    <small class="d-block text-muted text-truncate" style="max-width: 240px;">{{ $category->description }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><code>{{ $category->slug }}</code></td>
                                    <td class="text-center"><strong>{{ $category->products_count }}</strong></td>
                                    <td>
                                        <x-badge :variant="$category->is_active ? 'success' : 'danger'">
                                            {{ $category->is_active ? 'Hiển thị' : 'Đang ẩn' }}
                                        </x-badge>
                                    </td>
                                    <td>
                                        <div class="table-action-btns justify-content-end">
                                            <a href="{{ route('admin.categories.edit', $category) }}" class="tbl-btn" title="Chỉnh sửa">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline m-0"
                                                  onsubmit="return confirm('Xác nhận xóa danh mục này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tbl-btn tbl-btn-delete border-0" title="Xóa danh mục">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">Chưa có danh mục nào phù hợp.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($categories->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $categories->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
