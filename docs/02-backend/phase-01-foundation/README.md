# Backend phase 01 — Foundation

Phạm vi: cấu hình dùng chung, middleware, bảo mật HTTP, rate limiters, cache keys, query helpers và quy trình ghép routes. TV1 điều phối phần nền tảng và là chủ sở hữu `routes/web.php`.

## 2026-12-10 — TV2 / TASK 1: Khảo sát và Enum chuẩn hóa — Đang làm

- File tạo mới: `app/Enums/OrderStatus.php`, `app/Enums/PaymentStatus.php`, `app/Enums/PaymentMethod.php`, `app/Enums/CancelledBy.php`, `database/migrations/2026_12_10_000001_add_reconciliation_flag_to_payments_table.php`.
- File đã sửa: `app/Models/Payment.php`, `app/Http/Controllers/PaymentCallbackController.php`, `docs/01-system-design/backend/README.md`, `docs/01-system-design/shared/README.md`, `docs/01-system-design/CHANGELOG.md`, `docs/features/team-integration/progress/progress-backend.md`.
- Luồng MVC thực tế: callback → xác thực chữ ký → transaction/khóa Order và Payment → nếu giao dịch đến sau hủy/hết hạn, ghi `refund_pending` và `needs_reconciliation=true`; các Enum khớp giá trị từ migrations hiện có.
- Route/schema/service contract thay đổi: thêm `payments.needs_reconciliation` bằng migration mới vì schema chưa có cờ bền vững để truy vấn giao dịch cần đối soát; không sửa route hoặc service signature. Hợp đồng Enum được ghi ở shared/backend README để TV3 sử dụng.
- Đã xác minh: rà giá trị enum/khóa trong migrations, đối chiếu consumer callback/hủy; `php -l` tất cả file PHP mới/sửa và `git diff --check` đều đạt. Chưa chạy PHPUnit.
- Còn thiếu hoặc blocker: cần kiểm tra migration và callback trên MySQL `furniture_test`; chưa chuyển mọi consumer cũ (đặc biệt admin order UI/controller do TV3 sở hữu) sang Enum.
- Bước tiếp theo / thành viên phụ thuộc: chạy kiểm thử migration/callback trên MySQL `furniture_test`; TV3 dùng `OrderStatus::label()`/`allowedNext()` và các Enum payment/actor khi làm module đơn hàng; TV2 tiếp tục TASK 2 sau khi xác minh.

## Task implementation records

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.

## 2026-12-09 — TV1 / TASK 1: Khảo sát dự án và đối chiếu index — Đạt

- File tạo mới: `database/migrations/2026_12_09_000001_add_missing_storefront_and_coupon_indexes.php`.
- File đã sửa: không có.
- Luồng MVC thực tế: khảo sát `routes/web.php` → middleware (`EnsureAdmin`, `EnsureActiveUser`, `SyncCartSessionSnapshot`) → Controllers/Services TV1 → MySQL 8.0 schema & `EXPLAIN`.
- Route/schema/service contract thay đổi: thêm 5 index còn thiếu cho `categories`, `products`, `coupons`; không tạo trùng index/FK cũ; không đổi route/service contract.
- Đã xác minh: `php artisan migrate --force` trên `furniture` và `furniture_test`; `SHOW INDEX` & `EXPLAIN` trên MySQL `furniture_db` xác nhận sử dụng `idx_categories_active_sort`, `idx_products_name`, `idx_coupons_active_schedule`.
- Còn thiếu hoặc blocker: không có.
- Bước tiếp theo / thành viên phụ thuộc: TV1 bàn giao nền tảng dùng chung ở TASK 2 cho TV2/TV3.

## 2026-12-09 — TV1 / TASK 2: Nền tảng backend dùng chung — Đạt

- File tạo mới:
  - `config/trustedproxy.php`
  - `app/Http/Middleware/SecurityHeaders.php`
  - `app/Support/CacheKeys.php`
  - `app/Support/SqlLike.php`
  - `app/Support/Concerns/WhitelistsQueryParams.php`
  - `resources/views/errors/partials/storefront-error.blade.php`
  - `resources/views/errors/403.blade.php`, `404.blade.php`, `419.blade.php`, `429.blade.php`, `500.blade.php`, `503.blade.php`
  - `tests/Support/AssertsQueryBudget.php`
  - `tests/Unit/Support/FoundationSupportTest.php`
  - `tests/Feature/Foundation/SecurityAndFoundationTest.php`
- File đã sửa:
  - `bootstrap/app.php` (giữ nguyên alias `admin`, `active`, `SyncCartSessionSnapshot`; thêm `trustProxies`, global `SecurityHeaders`, và ngoại lệ CSRF duy nhất cho `api/payments/callback`)
  - `app/Providers/AppServiceProvider.php` (giữ nguyên Bootstrap 5 pagination, `preventLazyLoading`, `preventSilentlyDiscardingAttributes`, `prohibitDestructiveCommands`; bổ sung `URL::forceScheme('https')` khi production/HTTPS, share `ViewErrorBag` mặc định cho trang lỗi, và khai báo 12 named Rate Limiters)
  - `config/app.php` (giữ lưu trữ `UTC`, thêm `display_timezone` mặc định `Asia/Ho_Chi_Minh`)
  - `config/session.php` (tự động bật `secure` cookie khi `APP_URL` dùng `https://` hoặc `APP_ENV=production`, không dùng `env()` ngoài `config/*.php`)
  - `tests/TestCase.php` (tích hợp trait `Tests\Support\AssertsQueryBudget`, giữ nguyên chốt chặn MySQL `*_test`)
- Luồng MVC thực tế: HTTP Request → `TrustProxies` & `SecurityHeaders` → `web`/`api` middleware + named `RateLimiter` (`login`, `register`, `password-reset`, `orders-lookup`, `newsletter`, `contact`, `chat`, `cart-write`, `checkout`, `export`, `admin-write`, `catalog-search`) → Controller/Service (`CacheKeys`, `SqlLike`, `WhitelistsQueryParams`) → Blade View / trang lỗi `errors.{403,404,419,429,500,503}` kế thừa `layouts.storefront`.
- Route/schema/service contract thay đổi: không đổi URL/route contract hiện có; cung cấp hợp đồng dùng chung `App\Support\CacheKeys` (`furnitureshop:v1:`), `App\Support\SqlLike`, `App\Support\Concerns\WhitelistsQueryParams`, `Tests\Support\AssertsQueryBudget::assertMaxQueries()`, và các named limiters cho TV2/TV3 sử dụng.
- Đã xác minh:
  - `docker exec furniture_app php artisan test` trên MySQL `furniture_test`: **9 passed (74 assertions)**.
  - `docker exec furniture_app ./vendor/bin/pint --test ...`: **PASS (14 files)**.
  - `docker exec furniture_app php artisan route:list`: **68 routes** hoạt động bình thường.
- Còn thiếu hoặc blocker: Dockerfile production riêng cho Cloud Run sẽ đóng gói cùng workflow CI/CD ở TASK 8 để đồng bộ với pipeline build/deploy.
- Bước tiếp theo / thành viên phụ thuộc: TV2 và TV3 có thể dùng ngay các named Rate Limiters, `CacheKeys`, `SqlLike`, `WhitelistsQueryParams` và `$this->assertMaxQueries(...)`; TV1 chuyển sang TASK 3 & TASK 5.

## 2026-12-09 — TV1 / TASK 5: Ghép routes, trang công khai và newsletter — Đạt

- File tạo mới:
  - `database/migrations/2026_12_09_000002_create_newsletter_subscribers_table.php`
  - `app/Models/NewsletterSubscriber.php`
  - `app/Http/Requests/Storefront/SubscribeNewsletterRequest.php`
  - `app/Http/Controllers/NewsletterController.php`
  - `app/Http/Controllers/PublicPageController.php`
  - `tests/Feature/Storefront/PublicPagesAndNewsletterTest.php`
- File đã sửa:
  - `routes/web.php` (chuyển toàn bộ Closure thuộc phạm vi TV1 `/about`, `/contact`, `/terms`, `/return-policy`, `/newsletter/subscribe`, `/admin` root sang `PublicPageController`, `NewsletterController`, `Admin\DashboardController@redirectRoot`; bổ sung middleware `active` cho nhóm `/admin` và `throttle:newsletter`, `throttle:export`; giữ nguyên route đang chạy của TV2/TV3)
  - `resources/views/layouts/partials/storefront-footer.blade.php` (bổ sung trường honeypot ẩn `website` không đổi bố cục UI Freeze)
  - `phpunit.xml` (đồng bộ `<server>` cùng `<env force="true">` để `$_SERVER['APP_ENV'] = 'testing'` luôn hiệu lực khi chạy `docker compose exec app php artisan test`)
  - `.github/workflows/ci.yml` (thêm các file mới vào danh sách kiểm tra Pint)
- Luồng MVC thực tế:
  - `GET /about`, `/contact`, `/terms`, `/return-policy` → `PublicPageController` → `storefront.page`.
  - `POST /newsletter/subscribe` → `throttle:newsletter` → `SubscribeNewsletterRequest` (validate email + honeypot `website`) → `NewsletterController@subscribe` (`NewsletterSubscriber::firstOrCreate`, chống lộ email đã tồn tại, PRG redirect + flash `success`).
- Route/schema/service contract thay đổi: thêm bảng `newsletter_subscribers` (`uq_newsletter_subscribers_email`); giữ nguyên toàn bộ URI và route names đã chốt (`about`, `contact`, `policy.terms`, `policy.returns`, `newsletter.subscribe`).
- Đã xác minh:
  - `docker exec furniture_app php artisan test`: **19 passed (174 assertions)** trên MySQL `furniture_test`.
  - `docker exec furniture_app ./vendor/bin/pint --test ...`: **PASS (57 files)**.
  - `docker exec furniture_app php artisan route:list`: **68 routes**.
- Còn thiếu hoặc blocker: các route placeholder `/admin/products*`, `/admin/categories*`, `/admin/vouchers*` sẽ được thay bằng CRUD thật ở TASK 6; các Closure `/login`, `/register`, `/logout`, `/cart/coupon/*`, `/orders-lookup` thuộc boundary TV2/TV3 chờ TV2/TV3 bàn giao controller để ghép.
- Bước tiếp theo / thành viên phụ thuộc: chuyển sang TASK 6 (Admin Sản phẩm, Danh mục, Mã giảm giá & `CouponService`).
