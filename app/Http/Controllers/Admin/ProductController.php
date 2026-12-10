<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\AdminCatalogService;
use App\Support\SqlLike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly AdminCatalogService $catalogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category_id', 0);
        $status = (string) $request->query('status', '');

        $products = Product::query()
            ->with(['category:id,name,slug', 'primaryImage:id,product_id,path,is_primary'])
            ->withCount('orderItems')
            ->when($search !== '', static function ($query) use ($search): void {
                $pattern = SqlLike::contains(mb_substr($search, 0, 120));
                $query->where(static function ($sub) use ($pattern): void {
                    $sub->where('name', 'like', $pattern)
                        ->orWhere('sku', 'like', $pattern);
                });
            })
            ->when($categoryId > 0, static fn ($query) => $query->where('category_id', $categoryId))
            ->when($status === 'active', static fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', static fn ($query) => $query->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->select(['id', 'name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'search',
            'categoryId',
            'status'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        $categories = Category::query()
            ->select(['id', 'name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.form', [
            'product' => null,
            'categories' => $categories,
        ]);
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $uploadedImages = $request->file('images', []);
        $this->catalogService->createProduct(
            $request->validated(),
            is_array($uploadedImages) ? $uploadedImages : [],
            $request->user()
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Đã thêm sản phẩm mới vào danh mục cửa hàng.');
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        $product->load(['category:id,name', 'images']);
        $categories = Category::query()
            ->select(['id', 'name'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $uploadedImages = $request->file('images', []);
        $this->catalogService->updateProduct(
            $product,
            $request->validated(),
            is_array($uploadedImages) ? $uploadedImages : [],
            $request->user()
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Đã cập nhật thông tin sản phẩm và tồn kho.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $mode = $this->catalogService->deleteProduct($product, $request->user());
        $message = $mode === 'deactivated'
            ? 'Sản phẩm đã phát sinh trong đơn hàng nên được chuyển sang trạng thái ngừng kinh doanh (ẩn) để bảo toàn lịch sử đối soát.'
            : 'Đã xóa mềm sản phẩm khỏi danh mục cửa hàng.';

        return redirect()
            ->route('admin.products.index')
            ->with('success', $message);
    }
}
