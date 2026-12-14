# Backend system design

## Luồng MVC bắt buộc

```text
HTTP → routes/web.php → middleware → FormRequest → Policy → Controller
    → Service (nghiệp vụ/transaction) → Eloquent Model/DB
    → View/redirect hoặc JSON response
```

- Route chỉ khai báo URI, name, middleware và action. TV1 là chủ sở hữu `routes/web.php`; TV2/TV3 bàn giao route contract.
- FormRequest validate input; Policy/middleware xác thực role, ownership và trạng thái user.
- Controller điều phối, nạp dữ liệu và trả đúng Blade/JSON; không chứa luồng nghiệp vụ lớn.
- Service xử lý quy tắc nghiệp vụ, transaction, locks, idempotency, trạng thái và stock; Model định nghĩa fillable/casts/relations/scopes.
- Blade render ViewModel/data đã được Controller chuẩn bị; không query DB. JavaScript không là nguồn sự thật cho tiền, quyền, stock, payment hoặc trạng thái đơn.

## Phân công boundary

| Chủ sở hữu | Boundary chính | Điểm giao diện |
| --- | --- | --- |
| TV1 | nền tảng chung, storefront, dashboard/reports, catalog/coupon và route registry | cung cấp `CouponService`, middleware/limiter và ghép route contracts |
| TV2 | cart, checkout, payment, auth/account, cancellation và mọi thay đổi `products.stock` | cung cấp Enum, `CancellationService`, `StockService` cho TV3 |
| TV3 | orders/lookup, returns/reviews, chatbot, admin orders/returns/users | gọi services TV2, không tự cập nhật stock |

### Trạng thái TV3 chatbot sau TASK 5 (2026-12-13)

- `POST /chat/webhook` nhận message/session/preferences; `ChatController` lưu hội thoại và gọi `ChatbotService`. Service dùng candidate active products từ DB; `GeminiClient` chỉ chạy server-side khi cấu hình provider sẵn sàng, rồi backend whitelist IDs và dựng lại product cards/URL từ dữ liệu DB. Widget lưu nội dung, cards và câu hỏi gợi ý để khôi phục lịch sử.
- Follow-up ngắn về ngân sách/phòng/chất liệu/màu dùng ngữ cảnh chat trước để tiếp tục tư vấn. Người dùng xác nhận luồng chatbot hoạt động; Unit/API/Feature và RBAC automated verification thuộc TV3 TASK 6 tại `phase-08-verification/`. Không đổi route, schema hoặc hợp đồng giữa thành viên.

## Nguồn dữ liệu và hợp đồng

- Schema duy nhất: `database/migrations/`; không sửa migration đã chạy, không nhập SQL và không tạo schema/index trùng.
- Tiền, giá snapshot, stock, refund và order status lấy/được xác nhận ở backend.
- Return flow: tạo/duyệt không hoàn stock; chỉ ghi movement khi hàng đã nhận/kiểm tra và qua service TV2.
- Query list/detail dùng eager loading/pagination; danh sách file được sửa và ngân sách query ghi vào tracker sau task.
- Hạ tầng dev đang dùng file session/cache và queue `sync`; không mô tả job là chạy nền khi chưa có worker/driver production.
- `composer.json` khóa platform PHP 8.3.0 làm mức tối thiểu tương thích với runner/Docker; `composer.lock` giữ Laravel major 13 và nhận các bản vá bảo mật (hiện `13.46.0`).

### Contract Enum đơn hàng/thanh toán của TV2

- `App\Enums\OrderStatus`, `PaymentStatus`, `PaymentMethod`, `CancelledBy` là nguồn enum dùng chung cho các module đơn hàng của TV2/TV3; giá trị được đối chiếu từ migrations, không thay schema bằng migration mới.
- `OrderStatus::allowedNext()` chỉ mô tả luồng vận chuyển `preparing → awaiting_shipment → shipping → delivered`; hủy phải qua `CancellationService` để giữ logic khóa đơn và hoàn kho idempotent.
- Callback thanh toán đến trễ sau hủy/hết hạn lưu `payments.needs_reconciliation=true` và `refund_pending` để đối soát; cờ mới được thêm bằng migration riêng, không sửa migration cũ.
- Checkout hiện chỉ chấp nhận `cod`/`online_demo`, dù schema và Enum có thêm `vnpay`/`vietqr` cho tương thích dữ liệu/phương thức được dự trù.

## Kết quả đối chiếu TV3 — TASK 1 (2026-12-10)

- `return_requests.evidence_image` trong migration hiện hành là `string(500)->nullable()`; model `ReturnRequest` đã fillable trường này. Field đủ lưu path của một ảnh bằng chứng, nên không cần bảng/migration mới. `return_requests.order_id` không unique; index `(order_id, status)` và `user_id` đã tồn tại.
- Blade gửi một file tùy chọn tên `evidence` (JPEG/PNG/WebP); `ReturnRequestController` xác thực file và ownership, tạo yêu cầu cùng các dòng hàng trong transaction. Tuy nhiên code hiện lưu file mới vào `public` disk. Đây là phần chưa đạt yêu cầu private và phải được sửa ở task triển khai đổi trả, kèm route/policy cấp ảnh riêng; không sửa migration đã chạy.
- Không đổi route/schema/service contract ở khảo sát này. Không thêm index vì chưa có truy vấn chậm/EXPLAIN làm căn cứ. Chi tiết luồng, danh sách nguồn đã đọc và việc còn mở nằm trong record ngày 2026-12-10 tại `docs/02-backend/phase-05-orders-returns-reviews/README.md`.
- Enum TV2 chưa có trong `app/Enums/` trên nhánh được khảo sát; TV3 cần xác nhận nguồn enum/status trước khi triển khai các chuyển trạng thái phụ thuộc.

## TV3 — TASK 2: đơn khách và tra cứu vãng lai (2026-12-10)

- Customer orders stay on `/orders` and `/orders/{order}`. Queries are scoped through the authenticated user's `orders()` relation; `OrderPolicy` returns not-found for a non-owner. Lists use `paginate(8)`, selected item snapshot columns, `withCount('items')`, and the canonical `latestPayment()` relation. Detail loads snapshot items without `Product`, latest payment, ordered status history and actor names; server prepares `canCancel`, `canPay`, and `canReturn` flags.
- Customer cancellation validates and trims a required reason through `CancelOrderRequest`, then calls `CancellationService::cancelByCustomer`; controller does not touch stock. Already-cancelled and state-race results receive friendly redirects.
- Guest lookup is implemented in `OrderLookupController`: form validates `order_code` + phone/email `contact`, matches normalized values using `hash_equals`, returns a generic credential failure, and stores only one verified order ID in session for 10 minutes. Output masks phone/address and contains no payment details. The named limiter is registered in `AppServiceProvider` for per-IP and per-IP/code limits.
- Route contract changed for TV1, but TV3 did not edit `routes/web.php`: TV1 must replace the current GET closure with `OrderLookupController@index` and add POST `/orders-lookup` → `OrderLookupController@verify`, name `orders.lookup.verify`, middleware `throttle:orders-lookup`. Until that integration lands, guest lookup is not reachable end-to-end.
- The TV2 OrderStatus enum is still absent on this branch. `OrderStatusDisplay` maps only the five persisted DB values as a temporary display adapter; it must be connected to TV2's enum after handoff. No schema change.

### 2026-12-11 update — guest lookup route integration

- After the route handoff was checked against the branch, the remaining GET closure was replaced with `OrderLookupController@index`; POST `/orders-lookup` now targets `OrderLookupController@verify` with `throttle:orders-lookup`. The lookup form posts to `route('orders.lookup.verify')`.
- Added `CustomerOrderAndLookupTest` for route binding/throttle, verified phone lookup and masking, generic failure/session clearing, customer order ownership, and cancellation validation/service behavior. PHP syntax and `git diff --check` pass; Docker runtime tests are pending because the local Docker API is unavailable to this session.
- The TV2 `OrderStatus` enum is still missing. Task 2 remains pending until TV2 handoff and MySQL `furniture_test` runs pass.

### 2026-12-11 update — use TV2 OrderStatus enum

- `OrderStatus` is now present on the merged `main` branch (`398a87b`). `OrderStatusDisplay::labels()` delegates to the enum cases and labels; order filters and customer Views therefore use the shared status contract.

### 2026-12-11 update — TV3 Task 2 verified

- TV3 Task 2 is complete on `Duc_Luong`: customer list/detail/cancellation and guest lookup are integrated with the routes and shared `OrderStatus` enum. `OrderController` uses `Gate::authorize()` because this repository's base Controller does not include the `AuthorizesRequests` trait.
- Verification in Docker: `CustomerOrderAndLookupTest` 5 passed (37 assertions); full suite 35 passed (462 assertions); Pint `--test` passed for the 3 Task 2 PHP files; `route:list --name=orders.lookup` shows GET and POST. No schema change.
- TV3 Task 3 was completed and verified later on 2026-12-11; see the completion record below.

### 2026-12-11 update — TV3 Task 3 verified

- Returns use existing return_requests and return_request_items; multiple requests per order remain supported, and no schema or migration was added. Active requests reserve purchased quantity until rejected or cancelled.
- New evidence is stored privately. The orders.returns.evidence route allows the owning customer or an active admin to stream the image, with compatibility for legacy evidence paths. Views no longer expose a direct public URL.
- The admin flow advances requested → approved → received → inspected → completed. Stock remains unchanged before completion; the inspected → completed transition invokes ReturnInventoryService and records an idempotent movement. Completed refunds require refund_amount; pending requests are not shown as refunded.
- Reviews require the same customer, delivered order, product and order item. Test evidence: ReturnsAndReviewsTest 4 passed (53 assertions), full suite 39 passed (515 assertions), Pint PASS.

## Mapping task → phase README

Sau mỗi mục TASK hoàn tất, cập nhật đúng phase README dưới `docs/02-backend/` theo bảng. Nếu một task chạm hai boundary, cập nhật cả hai phase liên quan.

| Thành viên / mục TASK | Phase README cần cập nhật |
| --- | --- |
| TV1-1 khảo sát/index | `phase-00-planning/`, `phase-01-foundation/` |
| TV1-2 nền tảng chung | `phase-01-foundation/` |
| TV1-3 storefront | `phase-03-catalog-inventory/` |
| TV1-4 dashboard/report/CSV | `phase-06-admin/` |
| TV1-5 routes/newsletter | `phase-01-foundation/` |
| TV1-6 admin catalog/coupon | `phase-03-catalog-inventory/`, `phase-06-admin/` |
| TV1-7 Unit/API/Feature kiểm thử | `phase-08-verification/`, `docs/04-testing/` |
| TV1-8 CI/CD + Google Cloud deploy readiness | `phase-08-verification/`, `docs/05-deployment/` |
| TV2-1 Enum/schema | `phase-01-foundation/` |
| TV2-2 cart/coupon | `phase-04-cart-checkout-payment/` |
| TV2-3 checkout | `phase-04-cart-checkout-payment/` |
| TV2-4 payment/timeout/cancel/stock | `phase-04-cart-checkout-payment/` |
| TV2-5 auth/account/address | `phase-02-auth-account/` |
| TV2-6 dữ liệu checkout/payment | `phase-04-cart-checkout-payment/` |
| TV2-7 Unit/API/Feature tests + RBAC | `phase-02-auth-account/`, `phase-08-verification/`, `docs/04-testing/` |
| TV3-1 evidence schema | `phase-05-orders-returns-reviews/` |
| TV3-2 orders/guest lookup | `phase-05-orders-returns-reviews/` |
| TV3-3 returns/refund/reviews | `phase-05-orders-returns-reviews/` |
| TV3-4 admin orders/returns/users | `phase-06-admin/` |
| TV3-5 chatbot | `phase-07-chatbot/` |
| TV3-6 Gemini chatbot + Unit/API/Feature tests + RBAC | `phase-05-orders-returns-reviews/`, `phase-06-admin/`, `phase-07-chatbot/`, `phase-08-verification/`, `docs/04-testing/` |

## Ghi nhận task để thành viên sau tiếp tục

Tracker tiến độ: `docs/features/team-integration/progress/progress-backend.md`. Mỗi lần đóng mục cần ghi trạng thái, ngày, người thực hiện, file đã sửa/tạo, luồng MVC thực tế, route/schema/service contract, bằng chứng xác minh và phần còn lại.

Đồng thời cập nhật:

- phase README được mapping ở trên: kết quả task, file thực sự thay đổi, MVC flow thực tế, kiểm tra đã chạy và bước tiếp theo;
- tài liệu `shared/` khi đổi hợp đồng/service/schema/ownership giữa thành viên;
- `frontend/README.md` khi đổi route/field/status/action mà FE tiêu thụ;
- `docs/01-system-design/CHANGELOG.md` để thành viên sau biết thay đổi nào vừa được chốt.

Nếu task không đổi contract thiết kế, ghi rõ “không đổi contract”; không bỏ qua cập nhật vì phase đã có tài liệu. Không ghi hoàn thành khi chỉ mới sửa code mà chưa có bằng chứng.


## CI/CD, test evidence và production target

TV1 sở hữu GitHub Actions CI và deploy-readiness; TV2/TV3 viết Unit/API/Feature tests cho module thuộc mình. Production target mặc định được ghi tại `docs/05-deployment/README.md`; local vẫn dùng Docker Compose. RBAC phải được kiểm chứng qua middleware/Policy/Gate và test quyền cho phép/từ chối, không chỉ ẩn controls ở giao diện.

## Hạ tầng nền tảng dùng chung đã bàn giao (2026-12-09 — TV1 TASK 1 & 2)

- **Middleware & Bảo mật HTTP (`bootstrap/app.php`):** `TrustProxies` đọc `config/trustedproxy.php`; `App\Http\Middleware\SecurityHeaders` gắn toàn cục (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy-Report-Only`, và `HSTS` ở production); ngoại lệ CSRF duy nhất cho `api/payments/callback`; giữ nguyên alias `admin`, `active` và `SyncCartSessionSnapshot`.
- **Thời gian & Cookie:** lưu DB theo `UTC` (`config('app.timezone')`), múi giờ hiển thị `config('app.display_timezone')` (`Asia/Ho_Chi_Minh`); `config/session.php` tự bật `secure` cookie trên HTTPS/production.
- **Named Rate Limiters (`AppServiceProvider`):** `login`, `register`, `password-reset`, `orders-lookup`, `newsletter`, `contact`, `chat`, `cart-write`, `checkout`, `export`, `admin-write`, `catalog-search` (khóa kết hợp IP và email hoặc `user_id`).
- **Helpers & Test Support:** `App\Support\CacheKeys` (tiền tố `furnitureshop:v1:`), `App\Support\SqlLike` (`escape`, `contains`, `prefix`), trait `App\Support\Concerns\WhitelistsQueryParams`, trang lỗi `resources/views/errors/{403,404,419,429,500,503}.blade.php` kế thừa `layouts.storefront`, và `$this->assertMaxQueries(...)` trong `Tests\Support\AssertsQueryBudget` (đã gắn sẵn vào `Tests\TestCase`).
- **Storefront & Khung CI cơ bản (2026-12-09 — TV1 TASK 3):** `StorefrontController` mỏng uỷ quyền sang `App\Services\StorefrontCatalogService` (scoped theo request, cache menu danh mục 10 phút & các khối trang chủ 5 phút qua `CacheKeys`, validate `CatalogFilterRequest` `min_price <= max_price`, whitelist `sort`/`per_page`, escape `% _ \` qua `SqlLike`, gắn `throttle:catalog-search`, chi tiết sản phẩm đọc `stock` trực tiếp từ DB, phân trang `reviews` kèm `user:id,name` và lấy 4 sản phẩm liên quan trong 1 query). Đã khởi tạo `.github/workflows/ci.yml` cơ bản chạy Pint, Vite build và PHPUnit trên MySQL `furniture_test`.
- **Dashboard, Báo cáo CSV, Trang công khai & Newsletter (2026-12-09 — TV1 TASK 4 & 5):** `RevenueCalculationService` tổng hợp trực tiếp trên MySQL với subquery hoàn tiền gom theo `order_id` và `CONVERT_TZ` sang `Asia/Ho_Chi_Minh`, không dồn Collection vào RAM; `DashboardController` cache KPI 5 phút và lấy 10 đơn gần nhất kèm `user:id,name`; `ReportController` dùng `RevenueReportFilterRequest` (giới hạn <= 366 ngày), `RevenueReportPolicy` (`reports.view`, `reports.export`), `throttle:export`, audit log, `streamDownload` + `cursor()` + UTF-8 BOM + `CsvSanitizer` chống CSV injection. Các trang `/about`, `/contact`, `/terms`, `/return-policy` chuyển sang `PublicPageController`; `/newsletter/subscribe` chuyển sang `NewsletterController` + `SubscribeNewsletterRequest` + bảng `newsletter_subscribers` (honeypot, `throttle:newsletter`, PRG, chống lộ email tồn tại).
- **Admin Catalog & CouponService (2026-12-10 — TV1 TASK 6):** Thay toàn bộ `admin.placeholder` của `/admin/categories*`, `/admin/products*`, `/admin/vouchers*` bằng `Admin\CategoryController`, `Admin\ProductController`, `Admin\VoucherController` (phân trang 15, `throttle:admin-write`, `CategoryPolicy`/`ProductPolicy`/`CouponPolicy`, `SaveCategoryRequest`/`SaveProductRequest`/`SaveCouponRequest`). `AdminCatalogService` tự sinh slug duy nhất, chặn xóa danh mục còn sản phẩm, ẩn thay vì xóa cứng sản phẩm đã phát sinh đơn hàng, upload nhiều ảnh (`jpg,jpeg,png,webp`, cấm SVG, làm sạch EXIF qua GD, ghi file trước transaction / xóa khi rollback / xóa ảnh cũ sau commit), xóa `CacheKeys::storefrontKeys()`, và tích hợp cầu nối `StockService::adjustByAdmin(...)` / `product_stock_movements` (`admin_adjustment` có `lockForUpdate()`). Bàn giao `App\Services\CouponService` (`validateAndCalculate`, `redeemInTransaction` có `lockForUpdate()`) trên bảng `coupons` cho TV2.
- **Kiểm thử tổng thể, Ma trận RBAC, CI/CD & Cloud Run Readiness (2026-12-10 — TV1 TASK 7 & 8):** Đạt **30/30 tests (412 assertions)** trên MySQL `furniture_test` bao gồm Unit tests cho `CouponService`, `RevenueCalculationService`, `CsvSanitizer`, `CacheKeys`/`SqlLike`/`WhitelistsQueryParams`, Feature tests cho Storefront/Newsletter/Dashboard/Reports/Admin Catalog và `Tv1RbacMatrixTest` phủ toàn bộ 20 endpoint của TV1. Hoàn thiện `.github/workflows/ci.yml` (thêm `composer audit`, `npm audit`, job build & smoke-test `Dockerfile.production`), `.dockerignore`, `.gitignore` (`gha-creds-*.json`) và `.github/workflows/deploy-gcp.yml` (OIDC Workload Identity Federation + GitHub Environment `production`).
