<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && (bool) $user->is_active;
    }

    protected function prepareForValidation(): void
    {
        $merges = [];

        if ($this->filled('sku')) {
            $merges['sku'] = mb_strtoupper(trim((string) $this->input('sku')));
        }

        if ($this->filled('slug')) {
            $merges['slug'] = Str::slug((string) $this->input('slug'));
        }

        if ($merges !== []) {
            $this->merge($merges);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|int|string|null $routeProduct */
        $routeProduct = $this->route('product');
        $ignoreId = $routeProduct instanceof Product ? $routeProduct->getKey() : $routeProduct;

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'sku' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($ignoreId),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stock_note' => ['nullable', 'string', 'max:255'],
            'material' => ['nullable', 'string', 'max:100'],
            'dimensions' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:100'],
            'origin' => ['nullable', 'string', 'max:100'],
            'warranty_period' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:4096',
                'dimensions:min_width=50,min_height=50,max_width=6000,max_height=6000',
            ],
            'primary_image_id' => ['nullable', 'integer'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục sản phẩm.',
            'category_id.exists' => 'Danh mục được chọn không tồn tại hoặc đã bị xóa.',
            'sku.required' => 'Mã SKU sản phẩm là bắt buộc.',
            'sku.unique' => 'Mã SKU này đã được sử dụng cho sản phẩm khác.',
            'slug.unique' => 'Đường dẫn (slug) sản phẩm đã tồn tại.',
            'price.min' => 'Giá bán sản phẩm không được nhỏ hơn 0.',
            'discount_percent.max' => 'Phần trăm giảm giá phải nằm trong khoảng 0 đến 100.',
            'stock.min' => 'Số lượng tồn kho không được nhỏ hơn 0.',
            'images.max' => 'Mỗi lần chỉ được tải lên tối đa 6 ảnh sản phẩm.',
            'images.*.image' => 'Tệp tải lên phải là hình ảnh hợp lệ (JPG, PNG, WebP).',
            'images.*.mimes' => 'Chỉ chấp nhận định dạng ảnh JPG, JPEG, PNG hoặc WebP (cấm SVG).',
            'images.*.mimetypes' => 'Nội dung tệp ảnh không hợp lệ (chỉ chấp nhận JPEG, PNG, WebP).',
            'images.*.max' => 'Mỗi ảnh không được vượt quá 4 MB.',
            'images.*.dimensions' => 'Kích thước ảnh phải từ 50x50 đến 6000x6000 pixel.',
        ];
    }
}
