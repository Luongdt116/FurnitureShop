# Backend phase 03 — Catalog and inventory

Phạm vi: storefront/catalog, danh mục, sản phẩm, coupon, ảnh sản phẩm và biến động kho. TV1 sở hữu storefront/catalog/coupon; TV2 là chủ sở hữu duy nhất của các luồng thay đổi `products.stock`.

## Task implementation records

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.

## 2026-12-09 — TV1 / TASK 3: Storefront — Đạt

- File tạo mới:
  - `app/Services/StorefrontCatalogService.php`
  - `app/Http/Requests/Storefront/CatalogFilterRequest.php`
  - `app/Http/Requests/Storefront/SearchSuggestionRequest.php`
  - `tests/Feature/Storefront/StorefrontModuleTest.php`
  - `.github/workflows/ci.yml` (khung CI sớm để tự động kiểm tra Pint, Vite build và PHPUnit trên MySQL `furniture_test` ngay từ đợt push này)
- File đã sửa:
  - `app/Http/Controllers/StorefrontController.php` (chuyển thành Controller mỏng gọi `StorefrontCatalogService`)
  - `app/Providers/AppServiceProvider.php` (đăng ký `scoped(StorefrontCatalogService::class)` và View Composer cấp `$navigationCategories` cho header/footer, không query trong Blade)
  - `routes/web.php` (gắn middleware `throttle:catalog-search` cho `/catalog/search` và `/catalog/suggestions`, giữ nguyên URL & route names)
  - `resources/views/components/product-card.blade.php` (hỗ trợ relation `primaryImage` và `reviews_avg_rating`/`reviews_count` từ DB mà không đổi DOM/CSS)
  - `resources/views/storefront/product-detail.blade.php` (hiển thị đánh giá phân trang từ relation `user:id,name` và giờ `Asia/Ho_Chi_Minh`, giữ nguyên UI Freeze)
- Luồng MVC thực tế:
  - `GET /`, `/catalog`, `/catalog/search` → `CatalogFilterRequest` → `StorefrontController` → `StorefrontCatalogService` (`Product::active()`, `CacheKeys`, `SqlLike`, `WhitelistsQueryParams`, eager load `primaryImage`, tổng hợp `orderItems` bán chạy trong SQL) → Blade Views.
  - `GET /catalog/suggestions` → `throttle:catalog-search` → `SearchSuggestionRequest` → `StorefrontController` → `StorefrontCatalogService::getSearchSuggestions()` → JSON response (`id`, `name`, `sku`, `price`, `image`, `url`).
  - `GET /product/{slug}` → `StorefrontController` → `StorefrontCatalogService::getProductDetailData()` (đọc trực tiếp `stock` từ MySQL không cache, `withAvg`/`withCount`, phân trang `reviews` kèm `user:id,name`, 4 sản phẩm liên quan trong 1 query; sản phẩm ẩn trả `404`) → `storefront.product-detail`.
- Route/schema/service contract thay đổi: không đổi URL/route name hay JSON contract của FE; gắn thêm limiter `throttle:catalog-search` cho search & suggestions.
- Đã xác minh:
  - `docker exec furniture_app php artisan test`: **13 passed (121 assertions)** trên MySQL `furniture_test` (xác nhận `assertMaxQueries(8)` cho `/`, `/catalog`, `assertMaxQueries(4)` cho `/catalog/suggestions`, `assertMaxQueries(12)` cho `/product/{slug}`, sản phẩm ẩn trả `404`, escape `% _ \`, cập nhật `stock` phản ánh tức thì không bị dính cache).
  - `docker exec furniture_app ./vendor/bin/pint --test ...`: **PASS (47 files)**.
  - `npm run build`: **PASS**.
- Còn thiếu hoặc blocker: Admin CRUD `/admin/products*`, `/admin/categories*`, `/admin/vouchers*` và `CouponService` thuộc TASK 6.
- Bước tiếp theo / thành viên phụ thuộc: chuyển sang TASK 4 (Dashboard, Báo cáo & Xuất CSV) và TASK 5 (Trang công khai & Newsletter).

## 2026-12-10 — TV1 / TASK 6: Admin sản phẩm, danh mục và coupons — Đạt

- File tạo mới:
  - `app/Services/CouponService.php`
  - `app/Services/AdminCatalogService.php`
  - `app/Policies/CategoryPolicy.php`, `app/Policies/ProductPolicy.php`, `app/Policies/CouponPolicy.php`
  - `app/Http/Requests/Admin/SaveCategoryRequest.php`, `SaveProductRequest.php`, `SaveCouponRequest.php`
  - `app/Http/Controllers/Admin/CategoryController.php`, `ProductController.php`, `VoucherController.php`
  - `resources/views/admin/categories/index.blade.php`
  - `resources/views/admin/products/index.blade.php`, `resources/views/admin/products/form.blade.php`
  - `resources/views/admin/vouchers/index.blade.php`
  - `tests/Feature/Admin/AdminCatalogAndCouponTest.php`
- File đã sửa:
  - `routes/web.php` (thay toàn bộ `admin.placeholder` của `/admin/products*`, `/admin/categories*`, `/admin/vouchers*` bằng CRUD thật dưới `auth`, `active`, `admin` và `throttle:admin-write`)
  - `app/Providers/AppServiceProvider.php` (đăng ký `Gate::policy` cho `Category`, `Product`, `Coupon`)
  - `.github/workflows/ci.yml` (bổ sung các controller/service mới vào bước kiểm tra Pint)
- Luồng MVC thực tế:
  - `/admin/categories*`, `/admin/products*`, `/admin/vouchers*` → `auth`, `active`, `admin`, `throttle:admin-write` → `Save*Request` (`$request->validated()`, `Rule::unique()->ignore(...)`) → `Gate::authorize` (`CategoryPolicy` / `ProductPolicy` / `CouponPolicy`) → Admin Controller → `AdminCatalogService` / `CouponService` (transaction, `lockForUpdate()`, upload ảnh làm sạch EXIF trước transaction / dọn file khi lỗi / xóa ảnh cũ sau commit, xóa `CacheKeys::storefrontKeys()`, ghi audit log) → Blade `layouts.admin` (phân trang 15) & PRG redirect.
- Route/schema/service contract thay đổi:
  - Bổ sung CRUD routes cho `admin.categories.{index,store,edit,update,destroy}`, `admin.products.{index,create,store,edit,update,destroy}`, `admin.vouchers.{index,store,edit,update,destroy}` (giữ nguyên các tên route gốc `admin.products.index`, `admin.products.create`, `admin.categories.index`, `admin.vouchers.index`).
  - Bàn giao `App\Services\CouponService` (`normalizeCode`, `validateAndCalculate`, `redeemInTransaction` có `lockForUpdate()`) cho TV2 gọi trong giỏ hàng/checkout.
  - Điểm tích hợp tồn kho: `AdminCatalogService::adjustProductStockInTransaction()` tự động gọi `App\Services\StockService::adjustByAdmin(...)` khi TV2 bàn giao class này; trong thời gian chờ tích hợp, khóa dòng sản phẩm bằng `lockForUpdate()` và ghi nhận biến động `admin_adjustment` (`in`/`out`) vào `product_stock_movements`.
- Đã xác minh:
  - `docker exec furniture_app php artisan test`: **23 passed (242 assertions)** trên MySQL `furniture_test`.
  - `docker exec furniture_app ./vendor/bin/pint --test ...`: **PASS (69 files)**.
  - `docker exec furniture_app php artisan route:list`: **80 routes** (không còn màn hình placeholder nào).
- Còn thiếu hoặc blocker: không có.
- Bước tiếp theo / thành viên phụ thuộc: TV2 có thể tích hợp `CouponService` thay mã hardcode `AURA10`; TV1 chuyển sang TASK 7 & TASK 8 (tổng kết full bộ Unit/Feature/RBAC Matrix + hoàn thiện CI audit, `Dockerfile.production` và `deploy-gcp.yml`).
