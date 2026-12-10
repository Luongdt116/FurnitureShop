<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use App\Services\AdminCatalogService;
use App\Support\SqlLike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly AdminCatalogService $catalogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', static function ($query) use ($search): void {
                $pattern = SqlLike::contains(mb_substr($search, 0, 120));
                $query->where(static function ($sub) use ($pattern): void {
                    $sub->where('name', 'like', $pattern)
                        ->orWhere('slug', 'like', $pattern);
                });
            })
            ->when($status === 'active', static fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', static fn ($query) => $query->where('is_active', false))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'status' => $status,
            'editingCategory' => null,
        ]);
    }

    public function edit(Request $request, Category $category): View
    {
        Gate::authorize('update', $category);

        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => '',
            'status' => '',
            'editingCategory' => $category,
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $this->catalogService->createCategory($request->validated(), $request->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Đã thêm danh mục nội thất mới thành công.');
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $this->catalogService->updateCategory($category, $request->validated(), $request->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Đã cập nhật thông tin danh mục thành công.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $this->catalogService->deleteCategory($category, $request->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Đã xóa danh mục thành công.');
    }
}
