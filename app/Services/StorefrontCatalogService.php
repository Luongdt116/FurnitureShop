<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Support\CacheKeys;
use App\Support\Concerns\WhitelistsQueryParams;
use App\Support\SqlLike;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class StorefrontCatalogService
{
    use WhitelistsQueryParams;

    /** @var list<string> */
    private const CARD_COLUMNS = [
        'products.id',
        'products.category_id',
        'products.sku',
        'products.name',
        'products.slug',
        'products.price',
        'products.discount_percent',
        'products.dimensions',
        'products.material',
        'products.is_active',
    ];

    /** @var list<string> */
    private const DETAIL_COLUMNS = [
        'products.id',
        'products.category_id',
        'products.sku',
        'products.name',
        'products.slug',
        'products.description',
        'products.price',
        'products.discount_percent',
        'products.stock',
        'products.material',
        'products.dimensions',
        'products.color',
        'products.origin',
        'products.warranty_period',
        'products.is_active',
    ];

    /** @var list<string> */
    private const ALLOWED_SORTS = [
        'newest',
        'price-asc',
        'price-desc',
        'bestseller',
    ];

    /** @var list<int> */
    private const ALLOWED_PER_PAGE = [6, 12, 24, 50];

    private const DEFAULT_SLIDER_MAX_PRICE = 35000000;

    private ?Collection $navigationCategoriesMemo = null;

    /**
     * Header/footer active category list: 1 SQL query, cached for 10 minutes
     * and memoized within the current HTTP request.
     */
    public function getNavigationCategories(): Collection
    {
        if ($this->navigationCategoriesMemo !== null) {
            return $this->navigationCategoriesMemo;
        }

        $categories = Cache::remember(
            CacheKeys::categoriesMenu(),
            CacheKeys::TTL_CATEGORIES_MENU,
            static fn (): Collection => Category::query()
                ->select(['id', 'name', 'slug', 'image', 'sort_order'])
                ->where('is_active', true)
                ->withCount(['products' => static fn (Builder $query): Builder => $query->active()])
                ->orderBy('sort_order')
                ->get()
        );

        $this->navigationCategoriesMemo = $categories;

        return $categories;
    }

    /**
     * @return array{
     *     categories: Collection,
     *     featuredProducts: Collection,
     *     bestSellers: Collection,
     *     flashSales: Collection
     * }
     */
    public function getHomeData(): array
    {
        $navigationCategories = $this->getNavigationCategories();

        $categories = Cache::remember(
            CacheKeys::homeCategories(),
            CacheKeys::TTL_STOREFRONT_HOME,
            static fn (): Collection => $navigationCategories->take(8)->values()
        );

        $featuredProducts = Cache::remember(
            CacheKeys::homeFeatured(),
            CacheKeys::TTL_STOREFRONT_HOME,
            fn (): Collection => $this->hydrateCategories(
                $this->baseCardQuery()
                    ->orderByDesc('products.id')
                    ->take(6)
                    ->get(),
                $navigationCategories
            )
        );

        $bestSellers = Cache::remember(
            CacheKeys::homeBestSellers(),
            CacheKeys::TTL_STOREFRONT_HOME,
            function () use ($navigationCategories): Collection {
                $items = $this->baseCardQuery()
                    ->withSum([
                        'orderItems as total_sold' => static fn (Builder $query): Builder => $query->whereHas(
                            'order',
                            static fn (Builder $orders): Builder => $orders->where('status', '!=', 'cancelled')
                        ),
                    ], 'quantity')
                    ->orderByDesc('total_sold')
                    ->orderByDesc('products.discount_percent')
                    ->orderByDesc('products.id')
                    ->take(6)
                    ->get();

                $items->each(static fn (Product $product) => $product->setAttribute('is_bestseller', true));

                return $this->hydrateCategories($items, $navigationCategories);
            }
        );

        $flashSales = Cache::remember(
            CacheKeys::homeFlashSales(),
            CacheKeys::TTL_STOREFRONT_HOME,
            fn (): Collection => $this->hydrateCategories(
                $this->baseCardQuery()
                    ->where('products.discount_percent', '>', 0)
                    ->orderByDesc('products.discount_percent')
                    ->orderByDesc('products.id')
                    ->take(4)
                    ->get(),
                $navigationCategories
            )
        );

        return [
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
            'bestSellers' => $bestSellers,
            'flashSales' => $flashSales,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function getCatalogData(array $validated, Request $request): array
    {
        $categories = $this->getNavigationCategories();
        $whitelisted = $this->whitelistFilters($validated, [
            'category',
            'room',
            'material',
            'min_price',
            'max_price',
            'q',
        ]);

        $selectedCategory = (string) ($whitelisted['category'] ?? 'all');
        $selectedRoom = (string) ($whitelisted['room'] ?? 'all');
        $selectedMaterial = (string) ($whitelisted['material'] ?? 'all');
        $minPrice = isset($whitelisted['min_price']) ? (float) $whitelisted['min_price'] : null;
        $hasExplicitMaxPrice = $request->filled('max_price') && isset($whitelisted['max_price']);
        $maxPriceFilter = $hasExplicitMaxPrice ? (float) $whitelisted['max_price'] : null;
        $maxPriceDisplay = $maxPriceFilter ?? self::DEFAULT_SLIDER_MAX_PRICE;
        $searchQuery = (string) ($whitelisted['q'] ?? '');
        $sort = $this->whitelistSort($validated['sort'] ?? null, self::ALLOWED_SORTS, 'newest');
        $perPage = $this->whitelistPerPage($request->query('per_page'), self::ALLOWED_PER_PAGE, 6, 50);

        $query = $this->baseCardQuery();

        if ($selectedCategory !== 'all' && $selectedCategory !== '') {
            $matchedCategory = $categories->first(
                static fn (Category $cat): bool => $cat->slug === $selectedCategory
                    || (string) $cat->id === $selectedCategory
            );

            if ($matchedCategory !== null) {
                $query->where('products.category_id', $matchedCategory->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($selectedRoom !== 'all' && $selectedRoom !== '') {
            $escapedRoom = SqlLike::contains($selectedRoom);
            $query->where(static function (Builder $sub) use ($escapedRoom): void {
                $sub->where('products.dimensions', 'like', $escapedRoom)
                    ->orWhere('products.description', 'like', $escapedRoom)
                    ->orWhere('products.name', 'like', $escapedRoom);
            });
        }

        if ($selectedMaterial !== 'all' && $selectedMaterial !== '') {
            $query->where('products.material', 'like', SqlLike::contains($selectedMaterial));
        }

        if ($minPrice !== null) {
            $query->where('products.price', '>=', $minPrice);
        }

        if ($maxPriceFilter !== null) {
            $query->where('products.price', '<=', $maxPriceFilter);
        }

        if ($searchQuery !== '') {
            $containsPattern = SqlLike::contains($searchQuery);
            $query->where(static function (Builder $sub) use ($containsPattern): void {
                $sub->where('products.name', 'like', $containsPattern)
                    ->orWhere('products.sku', 'like', $containsPattern)
                    ->orWhere('products.material', 'like', $containsPattern)
                    ->orWhere('products.description', 'like', $containsPattern);
            });
        }

        switch ($sort) {
            case 'price-asc':
                $query->orderBy('products.price', 'asc')->orderByDesc('products.id');
                break;
            case 'price-desc':
                $query->orderBy('products.price', 'desc')->orderByDesc('products.id');
                break;
            case 'bestseller':
                $query->withSum([
                    'orderItems as total_sold' => static fn (Builder $sub): Builder => $sub->whereHas(
                        'order',
                        static fn (Builder $orders): Builder => $orders->where('status', '!=', 'cancelled')
                    ),
                ], 'quantity')
                    ->orderByDesc('total_sold')
                    ->orderByDesc('products.discount_percent')
                    ->orderByDesc('products.id');
                break;
            case 'newest':
            default:
                $query->orderByDesc('products.id');
                break;
        }

        /** @var LengthAwarePaginator $products */
        $products = $query->paginate($perPage)->withQueryString();
        $this->hydrateCategories($products->getCollection(), $categories);

        return [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'selectedRoom' => $selectedRoom,
            'selectedMaterial' => $selectedMaterial,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPriceDisplay,
            'searchQuery' => $searchQuery,
            'sort' => $sort,
            'perPage' => $perPage,
            'totalCount' => $products->total(),
        ];
    }

    /**
     * @return list<array{id: int, name: string, sku: string, price: string, image: string, url: string}>
     */
    public function getSearchSuggestions(string $query): array
    {
        if (mb_strlen($query) < 2) {
            return [];
        }

        $prefixPattern = SqlLike::prefix($query);
        $containsPattern = SqlLike::contains($query);
        $categories = $this->getNavigationCategories();

        $results = Product::query()
            ->active()
            ->select([
                'products.id',
                'products.category_id',
                'products.sku',
                'products.name',
                'products.slug',
                'products.price',
                'products.discount_percent',
            ])
            ->with(['primaryImage:id,product_id,path,is_primary'])
            ->where(static function (Builder $sub) use ($containsPattern): void {
                $sub->where('products.name', 'like', $containsPattern)
                    ->orWhere('products.sku', 'like', $containsPattern)
                    ->orWhere('products.material', 'like', $containsPattern);
            })
            ->orderByRaw(
                'CASE WHEN products.name LIKE ? THEN 0 WHEN products.sku LIKE ? THEN 1 ELSE 2 END, products.id DESC',
                [$prefixPattern, $prefixPattern]
            )
            ->take(6)
            ->get();

        $this->hydrateCategories($results, $categories);

        return $results->map(static function (Product $product): array {
            $primaryImg = $product->primaryImage;

            return [
                'id' => (int) $product->id,
                'name' => (string) $product->name,
                'sku' => (string) $product->sku,
                'price' => number_format((float) $product->price, 0, ',', '.').'₫',
                'image' => $primaryImg
                    ? asset($primaryImg->path)
                    : 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=200&q=80',
                'url' => route('product.detail', $product->slug),
            ];
        })->values()->all();
    }

    /**
     * Product detail reads stock directly from MySQL without caching; inactive
     * products return null so the controller aborts with HTTP 404.
     *
     * @return array{product: Product, relatedProducts: Collection, reviews: LengthAwarePaginator}|null
     */
    public function getProductDetailData(string $slug): ?array
    {
        $product = Product::query()
            ->active()
            ->select(self::DETAIL_COLUMNS)
            ->with([
                'category:id,name,slug',
                'images:id,product_id,path,alt_text,sort_order,is_primary',
            ])
            ->withAvg([
                'reviews as reviews_avg_rating' => static fn (Builder $query): Builder => $query->where('status', 'published'),
            ], 'rating')
            ->withCount([
                'reviews as reviews_count' => static fn (Builder $query): Builder => $query->where('status', 'published'),
            ])
            ->where(static function (Builder $query) use ($slug): void {
                $query->where('products.slug', $slug);
                if (ctype_digit($slug)) {
                    $query->orWhere('products.id', (int) $slug);
                }
            })
            ->first();

        if ($product === null) {
            return null;
        }

        $reviews = Review::query()
            ->select(['id', 'product_id', 'user_id', 'rating', 'comment', 'created_at'])
            ->where('product_id', $product->id)
            ->where('status', 'published')
            ->with(['user:id,name'])
            ->latest('created_at')
            ->paginate(5, ['*'], 'reviews_page')
            ->withQueryString();

        $relatedProducts = $this->baseCardQuery()
            ->where('products.id', '!=', $product->id)
            ->orderByRaw('CASE WHEN products.category_id = ? THEN 0 ELSE 1 END, products.id DESC', [$product->category_id])
            ->take(4)
            ->get();

        $this->hydrateCategories($relatedProducts, $this->getNavigationCategories());

        return [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'reviews' => $reviews,
        ];
    }

    private function baseCardQuery(): Builder
    {
        return Product::query()
            ->active()
            ->select(self::CARD_COLUMNS)
            ->with(['primaryImage:id,product_id,path,is_primary'])
            ->withAvg([
                'reviews as reviews_avg_rating' => static fn (Builder $query): Builder => $query->where('status', 'published'),
            ], 'rating')
            ->withCount([
                'reviews as reviews_count' => static fn (Builder $query): Builder => $query->where('status', 'published'),
            ]);
    }

    private function hydrateCategories(Collection $products, Collection $categories): Collection
    {
        if ($products->isEmpty()) {
            return $products;
        }

        $categoriesById = $categories->keyBy('id');
        $missing = collect();

        foreach ($products as $product) {
            if (! $product instanceof Product) {
                continue;
            }

            $matched = $categoriesById->get($product->category_id);
            if ($matched !== null) {
                $product->setRelation('category', $matched);
            } else {
                $missing->push($product);
            }
        }

        if ($missing->isNotEmpty()) {
            $missing->load('category:id,name,slug');
        }

        return $products;
    }
}
