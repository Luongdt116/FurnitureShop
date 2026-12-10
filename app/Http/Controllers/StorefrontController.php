<?php

namespace App\Http\Controllers;

use App\Http\Requests\Storefront\CatalogFilterRequest;
use App\Http\Requests\Storefront\SearchSuggestionRequest;
use App\Services\StorefrontCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly StorefrontCatalogService $catalogService
    ) {}

    public function home(): View
    {
        return view('storefront.home', $this->catalogService->getHomeData());
    }

    public function catalog(CatalogFilterRequest $request): View
    {
        return view(
            'storefront.catalog',
            $this->catalogService->getCatalogData($request->validated(), $request)
        );
    }

    public function search(CatalogFilterRequest $request): View
    {
        return $this->catalog($request);
    }

    public function searchSuggestions(SearchSuggestionRequest $request): JsonResponse
    {
        return response()->json(
            $this->catalogService->getSearchSuggestions($request->normalizedQuery())
        );
    }

    public function productDetail(string $slug): View
    {
        $detailData = $this->catalogService->getProductDetailData($slug);

        abort_if($detailData === null, 404, 'Không tìm thấy sản phẩm nội thất yêu cầu.');

        return view('storefront.product-detail', $detailData);
    }
}
