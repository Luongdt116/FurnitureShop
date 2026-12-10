@extends('layouts.admin')

@section('title', $product ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới')

@section('content')
<section class="admin-view-panel active" id="admin-product-form-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="text-uppercase fw-bold small" style="color: var(--accent); letter-spacing: 0.08em;">Danh mục sản phẩm</span>
            <h2 class="h4 font-heading fw-bold mb-1">
                {{ $product ? 'Chỉnh sửa: ' . $product->name : 'Thêm mới sản phẩm nội thất' }}
            </h2>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <form action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
          method="POST"
          enctype="multipart/form-data"
          id="admin-product-form">
        @csrf
        @if($product)
            @method('PUT')
        @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="admin-card p-4 mb-4">
                    <h3 class="h6 font-heading fw-bold mb-3">Thông tin cơ bản & thông số kỹ thuật</h3>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="prod-name" class="form-label">Tên sản phẩm <span class="required">*</span></label>
                            <input type="text" id="prod-name" name="name" class="form-control form-input"
                                   value="{{ old('name', $product?->name) }}" required maxlength="255"
                                   placeholder="Ví dụ: Sofa Da Bò Ý Bergamo 3 Chỗ">
                        </div>
                        <div class="col-md-4">
                            <label for="prod-sku" class="form-label">Mã SKU <span class="required">*</span></label>
                            <input type="text" id="prod-sku" name="sku" class="form-control form-input"
                                   value="{{ old('sku', $product?->sku) }}" required maxlength="50"
                                   placeholder="SF-BG-01">
                        </div>

                        <div class="col-md-6">
                            <label for="prod-category" class="form-label">Danh mục <span class="required">*</span></label>
                            <select id="prod-category" name="category_id" class="form-select form-input" required>
                                <option value="">-- Chọn danh mục --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('category_id', $product?->category_id) === (int) $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="prod-slug" class="form-label">Slug URL (để trống tự sinh)</label>
                            <input type="text" id="prod-slug" name="slug" class="form-control form-input"
                                   value="{{ old('slug', $product?->slug) }}" maxlength="255"
                                   placeholder="sofa-da-bo-y-bergamo">
                        </div>

                        <div class="col-md-4">
                            <label for="prod-material" class="form-label">Chất liệu</label>
                            <input type="text" id="prod-material" name="material" class="form-control form-input"
                                   value="{{ old('material', $product?->material) }}" maxlength="100"
                                   placeholder="Gỗ sồi Bắc Mỹ, Da bò Ý">
                        </div>
                        <div class="col-md-4">
                            <label for="prod-dimensions" class="form-label">Kích thước</label>
                            <input type="text" id="prod-dimensions" name="dimensions" class="form-control form-input"
                                   value="{{ old('dimensions', $product?->dimensions) }}" maxlength="100"
                                   placeholder="220 x 95 x 85 cm">
                        </div>
                        <div class="col-md-4">
                            <label for="prod-color" class="form-label">Màu sắc</label>
                            <input type="text" id="prod-color" name="color" class="form-control form-input"
                                   value="{{ old('color', $product?->color) }}" maxlength="100"
                                   placeholder="Nâu Cognac, Kem Ivory">
                        </div>

                        <div class="col-md-6">
                            <label for="prod-origin" class="form-label">Xuất xứ</label>
                            <input type="text" id="prod-origin" name="origin" class="form-control form-input"
                                   value="{{ old('origin', $product?->origin) }}" maxlength="100"
                                   placeholder="Italy / Việt Nam xuất khẩu">
                        </div>
                        <div class="col-md-6">
                            <label for="prod-warranty" class="form-label">Thời hạn bảo hành</label>
                            <input type="text" id="prod-warranty" name="warranty_period" class="form-control form-input"
                                   value="{{ old('warranty_period', $product?->warranty_period) }}" maxlength="100"
                                   placeholder="5 năm khung kết cấu">
                        </div>

                        <div class="col-12">
                            <label for="prod-description" class="form-label">Mô tả chi tiết</label>
                            <textarea id="prod-description" name="description" class="form-control form-textarea" rows="4" maxlength="10000">{{ old('description', $product?->description) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Product Images Upload & Management --}}
                <div class="admin-card p-4">
                    <h3 class="h6 font-heading fw-bold mb-2">Hình ảnh trưng bày</h3>
                    <p class="text-muted small mb-3">Hỗ trợ JPG, JPEG, PNG, WebP (tối đa 4 MB/ảnh, tối đa 6 ảnh/lần tải; cấm SVG; tự động làm sạch metadata EXIF).</p>

                    <div class="mb-3">
                        <label for="prod-images" class="form-label">Tải lên ảnh mới</label>
                        <input type="file" id="prod-images" name="images[]" class="form-control form-input"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                    </div>

                    @if($product && $product->images->isNotEmpty())
                        <div class="row g-3 mt-1">
                            @foreach($product->images as $img)
                                <div class="col-sm-6 col-md-4">
                                    <div class="border rounded-3 p-2 h-100 d-flex flex-column gap-2">
                                        <img src="{{ asset($img->path) }}" alt="{{ $img->alt_text ?? $product->name }}"
                                             style="width: 100%; height: 120px; object-fit: cover; border-radius: 6px;">
                                        <label class="small d-flex align-items-center gap-2">
                                            <input type="radio" name="primary_image_id" value="{{ $img->id }}" @checked($img->is_primary)>
                                            <span>Ảnh đại diện chính</span>
                                        </label>
                                        <label class="small text-danger d-flex align-items-center gap-2">
                                            <input type="checkbox" name="remove_image_ids[]" value="{{ $img->id }}">
                                            <span>Xóa ảnh này</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="admin-card p-4 mb-4">
                    <h3 class="h6 font-heading fw-bold mb-3">Giá bán & Tồn kho</h3>

                    <div class="mb-3">
                        <label for="prod-price" class="form-label">Giá niêm yết (VNĐ) <span class="required">*</span></label>
                        <input type="number" id="prod-price" name="price" class="form-control form-input"
                               value="{{ old('price', $product !== null ? (float) $product->price : 0) }}"
                               min="0" step="1000" required>
                    </div>

                    <div class="mb-3">
                        <label for="prod-discount" class="form-label">Giảm giá (%)</label>
                        <input type="number" id="prod-discount" name="discount_percent" class="form-control form-input"
                               value="{{ old('discount_percent', $product?->discount_percent ?? 0) }}"
                               min="0" max="100">
                    </div>

                    <div class="mb-3">
                        <label for="prod-stock" class="form-label">Số lượng tồn kho <span class="required">*</span></label>
                        <input type="number" id="prod-stock" name="stock" class="form-control form-input"
                               value="{{ old('stock', $product?->stock ?? 0) }}"
                               min="0" max="1000000" required>
                        <small class="form-helper d-block mt-1">Thay đổi tồn kho được ghi nhận vào bảng <code>product_stock_movements</code> (<code>admin_adjustment</code>).</small>
                    </div>

                    <div class="mb-3">
                        <label for="prod-stock-note" class="form-label">Ghi chú biến động kho</label>
                        <input type="text" id="prod-stock-note" name="stock_note" class="form-control form-input"
                               value="{{ old('stock_note') }}" maxlength="255"
                               placeholder="Ví dụ: Nhập lô hàng mới tháng 12">
                    </div>

                    <div class="mb-4 pt-2 border-top">
                        <input type="hidden" name="is_active" value="0">
                        <label class="d-flex align-items-center gap-2" style="cursor: pointer;">
                            <input type="checkbox" name="is_active" value="1"
                                   @checked((bool) old('is_active', $product ? $product->is_active : true))>
                            <span class="fw-semibold small">Mở bán sản phẩm trên Storefront</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="admin-product-submit">
                        <i class="fas fa-floppy-disk"></i> {{ $product ? 'Lưu cập nhật sản phẩm' : 'Tạo sản phẩm mới' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</section>
@endsection
