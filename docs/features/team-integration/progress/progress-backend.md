# Tiến độ Backend theo PROMPT_BE_FURNITURESHOP_V3

Cập nhật khởi tạo: 2026-12-02  
Nguồn checklist: `docs/02-backend/phase-00-planning/PROMPT_BE_FURNITURESHOP_V3.docx`

## Cách ghi nhận

- Trước khi bắt đầu, đối chiếu từng mục với code, migrations và tài liệu tiến độ cũ. Trạng thái khởi tạo **Cần đối chiếu hiện trạng** không có nghĩa là chưa làm.
- Cập nhật ngay sau khi hoàn thành mỗi mục lớn `[TASK]`, không đợi xong toàn bộ prompt.
- Chỉ ghi **Đạt** khi có bằng chứng kiểm tra được (file/route/service, lệnh kiểm tra hoặc test phù hợp). Ghi **Đang làm**, **Chờ tích hợp** hoặc **Bị chặn** nếu chưa đủ điều kiện; nêu rõ phần còn thiếu.
- Mỗi lần cập nhật ghi ngày, bằng chứng và người cập nhật. Nếu mã nguồn hiện có đã hoàn thành một mục, xác minh lại rồi ghi nhận, không làm lại chỉ để khớp tracker.

## Điều kiện đầu vào FE

Prompt FE đã được phân bổ tại `docs/03-frontend/phase-01-setup/`; các phase và bằng chứng được theo dõi ở `docs/03-frontend/progress-frontend.md`. Prompt BE coi giao diện hiện tại là UI Freeze. Tracker FE ghi phase 01 đã bàn giao; các luồng còn lại đang chờ xác minh hoặc chưa hoàn thành, đặc biệt Admin Catalog và nghiệm thu end-to-end chatbot. Đối chiếu tracker FE khi tích hợp backend, không coi prompt FE đã đồng nghĩa toàn bộ FE đã được nghiệm thu.

## Thành viên 1 — Nền tảng, Storefront, báo cáo và Admin Catalog

| Mục TASK | Trạng thái | Cập nhật | File đã sửa/tạo, luồng MVC và bằng chứng / phần còn thiếu | Người cập nhật |
| --- | --- | --- | --- | --- |
| Khảo sát dự án và đối chiếu index | Đạt | 2026-12-09 | Tạo `2026_12_09_000001_add_missing_storefront_and_coupon_indexes.php` (`idx_categories_active_sort`, `idx_products_active_price`, `idx_products_active_discount`, `idx_products_name`, `idx_coupons_active_schedule`); khởi tạo & migrate MySQL `furniture_test`; xác minh `SHOW INDEX` + `EXPLAIN` trước/sau trên `furniture_db`. Không đổi contract. | TV1 |
| Nền tảng backend dùng chung | Đạt | 2026-12-09 | Tạo `config/trustedproxy.php`, `SecurityHeaders`, `CacheKeys` (`furnitureshop:v1:`), `SqlLike`, `WhitelistsQueryParams`, `errors/{403,404,419,429,500,503}.blade.php`, `Tests\Support\AssertsQueryBudget`, cùng Unit/Feature tests nền tảng; cập nhật `bootstrap/app.php`, `AppServiceProvider` (12 named limiters, HTTPS scheme), `config/app.php` (`display_timezone`), `config/session.php`. Bằng chứng: `php artisan test` 9 passed (74 assertions) trên `furniture_test`, `pint --test` PASS 14 files, `route:list` 68 routes. (Dockerfile Cloud Run production sẽ đóng gói ở TASK 8 CI/CD). | TV1 |
| Storefront | Đạt | 2026-12-09 | Tạo `StorefrontCatalogService`, `CatalogFilterRequest`, `SearchSuggestionRequest`, `StorefrontModuleTest` và khởi tạo sớm `.github/workflows/ci.yml`; cập nhật `StorefrontController` mỏng, `AppServiceProvider` (View Composer + scoped memoize), `routes/web.php` (`throttle:catalog-search`), `product-card.blade.php` & `product-detail.blade.php` (hỗ trợ `primaryImage` và phân trang `reviews` kèm `user:id,name`). Không đổi URL/JSON contract. Bằng chứng: `php artisan test` 13 passed (121 assertions) trên `furniture_test` (`assertMaxQueries` <= 8 danh sách / <= 12 chi tiết), `pint --test` PASS 47 files, `npm run build` PASS. | TV1 |
| Dashboard, báo cáo và CSV | Đạt | 2026-12-09 | Tối ưu `RevenueCalculationService` sang SQL aggregate + subquery hoàn tiền gom theo `order_id` + `CONVERT_TZ` + `cursorOrderReconciliation()`; tạo `RevenueReportFilterRequest` (<= 366 ngày), `RevenueReportPolicy` (`reports.view`, `reports.export`), `CsvSanitizer`, `CsvSanitizerTest`, `DashboardAndRevenueReportTest`; cập nhật `DashboardController` (cache KPI 5m, 10 đơn gần nhất kèm `user:id,name`) & `ReportController` (`streamDownload` + `cursor()`, UTF-8 BOM, audit log, `throttle:export`). Bằng chứng: `php artisan test` 19 passed (174 assertions), `pint --test` PASS 57 files. | TV1 |
| Ghép routes, trang công khai và newsletter | Đạt | 2026-12-09 | Tạo migration `2026_12_09_000002_create_newsletter_subscribers_table.php`, `NewsletterSubscriber`, `SubscribeNewsletterRequest`, `NewsletterController`, `PublicPageController`, `PublicPagesAndNewsletterTest`; chuyển toàn bộ Closure TV1 (`/about`, `/contact`, `/terms`, `/return-policy`, `/newsletter/subscribe`, `/admin` root) sang Controller thật, thêm honeypot & `throttle:newsletter`, chống lộ email trùng; đồng bộ `<server>` trong `phpunit.xml`. Bằng chứng: `route:list` 68 routes, `php artisan test` 19 passed (174 assertions). | TV1 |
| Admin sản phẩm, danh mục và coupons | Đạt | 2026-12-10 | Tạo `CouponService` (`validateAndCalculate`, `redeemInTransaction` có `lockForUpdate`), `AdminCatalogService`, `CategoryPolicy`, `ProductPolicy`, `CouponPolicy`, `SaveCategoryRequest`, `SaveProductRequest`, `SaveCouponRequest`, `Admin\{Category,Product,Voucher}Controller`, 4 Blade Views (`admin/{categories,products,vouchers}`) và `AdminCatalogAndCouponTest`; thay toàn bộ placeholder trong `routes/web.php` (kèm `throttle:admin-write`), upload nhiều ảnh cấm SVG + tách EXIF + cầu nối `StockService`/`product_stock_movements` (`admin_adjustment`). Bằng chứng: `php artisan test` 23 passed (242 assertions), `pint --test` PASS 69 files, `route:list` 80 routes. | TV1 |
| Unit/API/Feature tests, CI/CD và Google Cloud deploy readiness | Đạt | 2026-12-10 | Tạo `CouponServiceUnitTest`, `RevenueCalculationServiceUnitTest`, `NewsletterRateLimitTest`, `Tv1RbacMatrixTest` (ma trận RBAC 20 endpoint TV1), `Dockerfile.production`, `docker/cloudrun-entrypoint.sh`, `.dockerignore`, `.github/workflows/deploy-gcp.yml` (OIDC + `production` approval); nâng cấp `.github/workflows/ci.yml` (`composer audit`, `npm audit`, job `docker-production-build`) và `.gitignore` (`gha-creds-*.json`). Bằng chứng: `php artisan test` **30 passed (412 assertions)** trên MySQL `furniture_test`, `pint --test` **PASS 73 files**, `composer validate` & `composer audit` & `npm audit` & `npm run build` **PASS**, lịch sử CI GitHub Actions từ commit `60457fe`, `f0a4c21` trở đi. | TV1 |

## Thành viên 2 — Giỏ hàng, Checkout, Payment, Tài khoản và Kho

| Mục TASK | Trạng thái | Cập nhật | File đã sửa/tạo, luồng MVC và bằng chứng / phần còn thiếu | Người cập nhật |
| --- | --- | --- | --- | --- |
| Khảo sát và Enum chuẩn hóa | Đang làm | 2026-12-10 | Tạo `App\Enums\{OrderStatus,PaymentStatus,PaymentMethod,CancelledBy}` theo các giá trị schema; `OrderStatus` có `label()`/`allowedNext()` và tách hủy qua `CancellationService`. Schema ban đầu thiếu cờ đối soát bền vững cho IPN đến trễ, nên thêm migration `2026_12_10_000001_add_reconciliation_flag_to_payments_table.php`; cập nhật `Payment` cast/fillable và callback đặt `needs_reconciliation=true` khi nhận giao dịch paid sau khi đơn hủy/hết hạn. Không đổi route/service signature. Đã rà migrations, `php -l` các file PHP liên quan và `git diff --check` đạt; chưa chạy kiểm tra migration/callback trên MySQL. TV3 cần chuyển consumer trạng thái sang Enum khi làm phần đơn hàng. | TV2 |
| Giỏ guest, gộp giỏ và coupon | Chờ tích hợp | 2026-12-10 | Tạo `AuthController`, `CartCouponController`, FormRequest thêm/sửa/xóa giỏ; giới hạn quantity 1–99, ràng buộc xóa theo chủ sở hữu, lưu session guest 30 ngày và dọn bằng `cart:prune-guest` (`chunkById(500)`, lịch hằng ngày). `CartService::mergeGuestCart()` khóa sản phẩm theo ID tăng dần, cộng trùng trong transaction, giới hạn theo stock và báo rõ; giữ dòng ngừng bán/hết hàng trong session guest. Controller coupon dùng `CouponService` trên bảng `coupons`, subtotal đọc DB và redeem/kiểm tra lại trong transaction tạo đơn; route closure hardcode `AURA10` chờ TV1 ghép controller theo contract tại `docs/features/team-integration/route-contracts/README.md`. Không sửa `routes/web.php` song song. Bằng chứng hiện tại: `php -l` các PHP file liên quan và `git diff --check` PASS; chưa chạy test suite. | TV2 |
| Checkout và chống đặt vượt tồn | Cần đối chiếu hiện trạng | — | — | — |
| Thanh toán, timeout, CancellationService và StockService | Cần đối chiếu hiện trạng | — | — | — |
| Auth, hồ sơ, mật khẩu và địa chỉ | Cần đối chiếu hiện trạng | — | — | — |
| Cấp dữ liệu cho Checkout và Payment | Cần đối chiếu hiện trạng | — | — | — |
| Unit/API/Feature tests, RBAC và CI contract | Cần đối chiếu hiện trạng | — | — | — |

## Thành viên 3 — Đơn hàng, Returns, Reviews, Chatbot và Admin

| Mục TASK | Trạng thái | Cập nhật | File đã sửa/tạo, luồng MVC và bằng chứng / phần còn thiếu | Người cập nhật |
| --- | --- | --- | --- | --- |
| Khảo sát và migration ảnh bằng chứng | Đạt (khảo sát; không cần migration) | 2026-12-10 | Đã đối chiếu migration, ReturnRequest models, Order/Return/Review/Admin/Chat controllers, ChatbotService, ReturnInventoryService, form `orders/show`, filesystem config và widget `resources/js/chatbot/`: `evidence_image` nullable đủ lưu một path; order có thể có nhiều return request; index `(order_id,status)` và `user_id` đã tồn tại. Không đổi schema/contract. Controller hiện vẫn lưu ảnh ở `public`; private upload + route có Policy phải làm ở task triển khai đổi trả. Enum TV2 chưa có trong `app/Enums/`; cần xác nhận trước luồng trạng thái. Phase record: `docs/02-backend/phase-05-orders-returns-reviews/README.md`. | TV3 |
| Đơn khách và tra cứu vãng lai | Chờ TV1 + TV2 | 2026-12-10 | Đơn khách dùng scoped `user->orders()`, `OrderPolicy`, pagination 8, snapshot columns, `withCount`, `latestPayment()` và eager-loaded ordered history; hủy dùng FormRequest → Policy → `CancellationService::cancelByCustomer`. Guest lookup có controller/form/session 10 phút, normalize + `hash_equals`, limiter IP+code, masked PII/no payment. `php -l` sạch, `git diff --check` sạch; chưa chạy test/DB vì Docker daemon không kết nối. Chỉ xác minh/đóng Task 2 sau khi TV1 thay GET closure + thêm POST `/orders-lookup` (`orders.lookup.verify`, `throttle:orders-lookup`) và TV2 xác nhận Enum status; chưa chuyển Task 3. Chi tiết phase 05 và route contract member 1. | TV3 |
| Đổi trả, hoàn tiền và đánh giá | Cần đối chiếu hiện trạng | — | — | — |
| Admin đơn hàng, đổi trả và người dùng | Cần đối chiếu hiện trạng | — | — | — |
| Chatbot form nhu cầu + Gemini API | Cần đối chiếu hiện trạng | UI form mới; provider server-side; test bằng Http::fake | — | — |
| Unit/API/Feature tests, RBAC, EXPLAIN và kiểm tra bàn giao | Cần đối chiếu hiện trạng | — | — | — |


## Bổ sung cho báo cáo cuối kỳ (09/12/2026)

Đối chiếu hướng dẫn CI/CD, Unit Test, API Test và RBAC trên LMS. TV1 phụ trách workflow CI/CD/deploy-readiness; mỗi TV viết và ghi bằng chứng tests cho module riêng. Chatbot của TV3 được cập nhật từ rule-based/free text sang form nhu cầu + Gemini server-side; chưa đánh dấu xong cho đến khi có kiểm chứng API/Widget và fallback.
