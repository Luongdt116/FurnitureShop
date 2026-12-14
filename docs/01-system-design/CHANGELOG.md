# System design change log

Ghi thay đổi thiết kế và hợp đồng có ảnh hưởng tới phase tiếp theo. Đây là log nối tiếp; không dùng thay cho tracker task.

## 2026-12-14 — TV3 TASK 6 kiểm thử module và RBAC

- Bổ sung test Gemini provider qua `Http::fake()`, webhook/history product cards và RBAC cho admin đơn TV3; không cần API key thật.
- Full Laravel test suite trên PHP 8.3.37 + MySQL `furniture_test`: 57 passed (660 assertions). Không đổi route, schema hoặc service contract.
- Pint theo đúng scope CI đạt (87 files); Composer, tests, npm audit, Vite build và image production cũng đạt. Sửa `.dockerignore` để bỏ cache Laravel `bootstrap/cache/*.php` khỏi build context: cache dev có thể trỏ đến Pail nhưng image production dùng `--no-dev`, khiến `artisan package:discover` trước đây lỗi.
- Sửa bốn file PHP theo Pint; thêm `pint.json` loại khỏi lint đúng hai migration đã chạy, không sửa nội dung migration. Pint toàn repo hiện PASS (140 files). E2E browser/concurrency/load/EXPLAIN chưa xác minh. Xem phase 08.

## 2026-12-13 — TV2 TASK 6: dữ liệu Checkout và Payment

- Checkout controller truyền danh sách địa chỉ tài khoản, phương thức `PaymentMethod` enum và tóm tắt giỏ tính từ dữ liệu DB bằng minor units; địa chỉ mặc định chỉ điền sẵn vào các field đang có.
- Danh sách/chi tiết đơn hiển thị nhãn PaymentMethod/PaymentStatus từ Enum, trạng thái lấy từ DB, `payment_expires_at` hiển thị theo `Asia/Ho_Chi_Minh`; countdown JS chỉ hiển thị và không gửi yêu cầu hủy/cập nhật trạng thái.
- Không đổi URL, route, schema, migration hoặc payload (**không đổi contract**); không sửa `routes/web.php`. Phase record và tracker: `docs/02-backend/phase-04-cart-checkout-payment/README.md`, `docs/features/team-integration/progress/progress-backend.md`.
- Bằng chứng hiện có: Pint, PHP lint, Blade compile và `git diff --check` đạt; tests/browser/MySQL chưa chạy, còn theo dõi ở TASK 7.

## 2026-12-02 — FE handoff và quy trình cập nhật BE

- Trạng thái: nhóm xác nhận FE hoàn tất và bàn giao cho BE.
- Cập nhật `frontend/README.md` thành bản đồ hệ thống FE: stack Blade/MVC, file layout/style/component, luồng theo phase, route/data contract và quy tắc UI Freeze.
- Tạo yêu cầu trong prompt BE để từng thành viên cập nhật phase README, tracker và design docs sau mỗi mục TASK; ghi file thật sự sửa/tạo, MVC flow, contract, evidence và bước kế tiếp.
- Mapping từng mục TV1/TV2/TV3 sang phase backend được ghi tại `docs/02-backend/README.md`; `PHASE_UPDATE_TEMPLATE.md` chuẩn hóa record để thành viên sau tiếp tục. Prompt yêu cầu cập nhật `backend/README.md` và changelog sau mỗi mục; cập nhật `shared/`/`frontend/` khi hợp đồng liên quan thay đổi.
- Nguồn kiểm tra: các View hiện có, route contract và prompt FE. Những ghi chú E2E/placeholder trước đó vẫn được giữ làm follow-up kỹ thuật, không được diễn giải thành thay đổi thiết kế.


## 2026-12-06 — BE V3 đồng bộ form FE và phân công tài liệu theo máy thành viên

- Chốt prompt V3 làm bản giao việc hiện hành. Ghi rõ tài liệu phải đọc chung và danh sách phase/route-contract riêng cho TV1, TV2, TV3 bằng đường dẫn tương đối từ repo; đường dẫn Tuan6 chỉ là tham khảo ngoài repo nếu máy đó có.
- Khớp checkout với payload hiện có: `recipient_name`, `phone`, `province`, `district`, `ward`, `address_line`, `note`, `payment_method`, `idempotency_key`; không ép `address_id` khi form không gửi.
- Khớp đổi trả với một ảnh `evidence`, tối đa 4 MB; ảnh mới phải lưu private, giữ tương thích dữ liệu legacy. Đánh giá giới hạn 1.000 ký tự ở Blade và Controller.
- Khóa PHPUnit về MySQL `furniture_test`; `Tests\TestCase` kiểm tra connection và hậu tố `_test` trước khi boot Laravel, ngăn migration nhầm database dev.
- Checkout chỉ chấp nhận `cod`/`online_demo`, bắt buộc idempotency key UUID; giao TV2 thay phép tính tiền float hiện có bằng decimal chính xác trước nghiệm thu.


## 2026-12-09 — Bổ sung yêu cầu báo cáo cuối kỳ

- Prompt BE V3 được bổ sung CI/CD, Unit/API/Feature tests, RBAC và yêu cầu ghi bằng chứng quy trình theo hướng dẫn LMS. TV1 sở hữu GitHub Actions CI/CD/deploy readiness; TV2/TV3 viết test và policy checks trong phạm vi module.
- Chốt phương án triển khai mặc định Google Cloud: Cloud Run, Cloud SQL, Artifact Registry, Secret Manager và Cloud Storage; local vẫn chạy Docker Compose. Chưa tạo tài nguyên cloud hay deploy khi chưa có quyền/ngân sách.
- Chuyển yêu cầu chatbot đích sang form nhập nhu cầu sản phẩm + Gemini server-side; backend chỉ đưa ra thẻ sản phẩm được kiểm chứng từ catalog DB. Form chatbot là delta FE riêng, giữ nguyên shell/theme website.
- Kiểm thử CI không gọi Gemini thật; dùng Http::fake. Các secret không commit, Cloud Run uploads phải lưu bền vững ngoài filesystem container.

## 2026-12-09 — Bổ sung hướng dẫn cấu hình Gemini chatbot

- Nêu cách tạo key trong Google AI Studio, cấu hình `.env`/`config/services.php`/Secret Manager, endpoint Interactions API, header `x-goog-api-key`, giới hạn token/quota và xử lý lỗi. Làm rõ Gemini API key khác với CSRF/session token của khách và không bao giờ đi tới browser/log/Git.

## 2026-12-13 — TV3 TASK 5: chatbot sản phẩm và Gemini Interactions

- Thêm client Gemini server-side có JSON schema output, timeout, retry có điều kiện, log không chứa prompt/key, lọc thông tin cá nhân và fallback khi thiếu key/provider lỗi.
- Webhook nhận form nhu cầu; model chỉ chọn IDs từ active products đã truy vấn. Backend tự dựng thẻ, giá, ảnh, tồn kho và URL sản phẩm từ DB; lưu thẻ trong metadata message hiện có.
- Widget Shadow DOM giữ history/cards ở localStorage, tạo nodes bằng DOM API/textContent và chỉ điều hướng tới same-origin URL. Không đổi route/schema.
- Tại thời điểm triển khai ban đầu, môi trường làm việc chưa xác minh được Gemini provider và PHPUnit/E2E; chatbot có fallback theo catalog DB. Trạng thái sau rà soát tương tác được ghi tiếp bên dưới và trong `phase-07-chatbot/README.md`.
- Rà soát lỗi tương tác chat từ ảnh: follow-up ngắn như ngân sách “khoảng 30 triệu” trước đây bị phân loại ngoài phạm vi; cập nhật `ChatbotService` để giữ ngữ cảnh gợi ý sản phẩm và thêm unit regression test. PHP lint và `git diff --check` PASS; PHPUnit chờ xác minh trong PHP 8.3/Docker (Docker Desktop engine hiện không kết nối được).
- Người dùng xác nhận chatbot đã hoạt động; chốt TV3 TASK 5 theo xác nhận giao diện thủ công. Tự động kiểm thử provider/webhook và ma trận RBAC chuyển sang TV3 TASK 6; kế hoạch và hiện trạng test nằm tại `docs/02-backend/phase-08-verification/README.md`.

## 2026-12-10 — TV3 TASK 1: xác minh schema ảnh bằng chứng đổi trả

- Đối chiếu migration, Model, Controller, Blade upload và filesystem: `return_requests.evidence_image` nullable đủ giữ path một ảnh; nhiều `return_requests` trên một order vẫn được phép; các index order/status và user đã có.
- Không tạo migration/index và không đổi contract. Phát hiện implementation hiện lưu ảnh mới trên public disk; yêu cầu lưu private và route có kiểm quyền vẫn là việc cần làm ở task triển khai đổi trả. Enum trong `app/Enums/` chưa hiện diện trên nhánh đã khảo sát, cần TV2 xác nhận trước khi phụ thuộc vào enum.
- Ghi nhận phase tại `docs/02-backend/phase-05-orders-returns-reviews/README.md` và tracker tại `docs/features/team-integration/progress/progress-backend.md`.

## 2026-12-10 — TV3 TASK 2: orders và guest lookup

- Tối ưu hóa MVC orders: canonical `Order::latestPayment()`, pagination 8, selected snapshot columns, `withCount`, eager loading fixed relations, `OrderPolicy` và FormRequest cho filter/cancel. Customer cancel delegates to `CancellationService::cancelByCustomer`.
- Thêm guest lookup controller/request/View với xác minh order code + phone/email, normalized `hash_equals`, generic failure, limiter, 10-minute exact-order session, masked contact/address and no payment details.
- Route contract GET/POST `/orders-lookup` được ghi cho TV1. `routes/web.php` hiện vẫn có GET closure và chưa có POST action; không đổi route chung trong task này. Status mapping đang chờ TV2 Enum.
- Verification: PHP lint passed for added/changed PHP files and `git diff --check` passed. Docker daemon was unavailable, so no DB-backed or browser verification was run; keep task status at “Chờ tích hợp”.

## 2026-12-09 — TV1 hoàn tất TASK 1 & TASK 2 (Index bổ sung và nền tảng dùng chung)

- Khảo sát migrations & chạy `EXPLAIN` trên MySQL 8.0 (`furniture_db`); bổ sung migration `2026_12_09_000001_add_missing_storefront_and_coupon_indexes.php` cho `categories` (`idx_categories_active_sort`), `products` (`idx_products_active_price`, `idx_products_active_discount`, `idx_products_name`) và `coupons` (`idx_coupons_active_schedule`). Khởi tạo và migrate DB kiểm thử riêng `furniture_test`.
- Bàn giao nền tảng chung cho cả nhóm (không đổi URL/route contract): `config/trustedproxy.php`, `SecurityHeaders` middleware, ngoại lệ CSRF duy nhất `api/payments/callback`, cấu hình HTTPS/secure cookie & `display_timezone = Asia/Ho_Chi_Minh`, 12 named Rate Limiters trong `AppServiceProvider`, bộ trang lỗi `403/404/419/429/500/503` kế thừa `layouts.storefront`, `App\Support\CacheKeys` (`furnitureshop:v1:`), `App\Support\SqlLike`, `WhitelistsQueryParams`, và `Tests\Support\AssertsQueryBudget` (`assertMaxQueries`).
- Bằng chứng kiểm chứng: `php artisan test` trên MySQL `furniture_test` đạt **9/9 tests (74 assertions)**, `./vendor/bin/pint --test` **PASS (14 files)**, `php artisan route:list` **68 routes**.
- Việc còn mở của TV1: TASK 3–5 (Storefront cache/escape/whitelist, trang công khai & Newsletter), TASK 4 (tối ưu báo cáo & streaming CSV), TASK 6 (Admin Catalog & `CouponService`), TASK 7–8 (full test suite TV1 + CI/CD & Cloud Run Dockerfile/workflow).

## 2026-12-09 — TV1 hoàn tất TASK 3 (Storefront) và khởi tạo sớm khung CI GitHub Actions

- Khởi tạo `.github/workflows/ci.yml` chạy tự động trên `push` và `pull_request` (PHP 8.3, MySQL 8.0 `furniture_test`, Composer validate/install, Laravel Pint, Vite `npm ci && npm run build`, migrations & `php artisan test`) để ghi nhận lịch sử CI xuyên suốt các đợt commit tiếp theo; phần audit/Docker production/Cloud Run deploy sẽ hoàn tất và nghiệm thu ở TASK 8.
- Tách nghiệp vụ Storefront sang `App\Services\StorefrontCatalogService` kết hợp `CatalogFilterRequest` và `SearchSuggestionRequest`; `StorefrontController` chỉ điều phối MVC mỏng, giữ nguyên toàn bộ URL, JSON suggestions contract và UI Freeze.
- Menu danh mục cache 10 phút + memoize trong request qua View Composer; trang chủ cache 5 phút với tổng hợp bán chạy trong SQL và eager load `primaryImage`; catalog validate `min_price <= max_price` và whitelist `sort`/`per_page`; search/suggestions gắn `throttle:catalog-search` và escape `%`, `_`, `\`; trang chi tiết sản phẩm ẩn trả `404`, đọc `stock` trực tiếp từ DB, phân trang đánh giá kèm `user:id,name` và tải 4 sản phẩm liên quan trong 1 query.
- Bằng chứng kiểm chứng: `php artisan test` đạt **13/13 tests (121 assertions)** trên MySQL `furniture_test`, `./vendor/bin/pint --test` **PASS (47 files)**, `npm run build` **PASS**.
- Việc còn mở của TV1: TASK 4 (Dashboard, Báo cáo & CSV), TASK 5 (Trang công khai & Newsletter), TASK 6 (Admin Catalog & `CouponService`), TASK 7 & 8 (Full test suite/RBAC matrix & nghiệm thu CI/CD + Cloud Run).

## 2026-12-09 — TV1 hoàn tất TASK 4 (Dashboard, Báo cáo & CSV) và TASK 5 (Trang công khai & Newsletter)

- Nâng cấp `RevenueCalculationService` sang truy vấn tổng hợp thuần MySQL (subquery hoàn tiền gom theo `order_id`, đổi khoảng lọc `Asia/Ho_Chi_Minh` sang timezone lưu trữ và gom tháng bằng `CONVERT_TZ` tương thích `ONLY_FULL_GROUP_BY`, không nạp toàn bộ đơn hàng vào RAM).
- Bổ sung `RevenueReportFilterRequest` (validate khoảng ngày <= 366 ngày), `RevenueReportPolicy` (Gate `reports.view`, `reports.export`), `CsvSanitizer` (prefix `'` cho `=`, `+`, `-`, `@`), `throttle:export`, ghi audit log và streaming CSV qua `streamDownload` + `cursor()` có UTF-8 BOM; `DashboardController` cache KPI TTL 5 phút qua `CacheKeys`.
- Tách các Closure thuộc phạm vi TV1 trong `routes/web.php` sang `PublicPageController` (`/about`, `/contact`, `/terms`, `/return-policy`), `NewsletterController` (`/newsletter/subscribe` với `SubscribeNewsletterRequest`, bảng `newsletter_subscribers`, honeypot, `throttle:newsletter`, PRG, chống dò email trùng) và `DashboardController@redirectRoot` (`/admin`); giữ nguyên route đang hoạt động của TV2/TV3.
- Chuẩn hóa `phpunit.xml` bổ sung `<server>` song song `<env force="true">` để `$_SERVER['APP_ENV'] = 'testing'` luôn hiệu lực bên trong Docker container (`docker compose exec app php artisan test`).
- Bằng chứng kiểm chứng: `php artisan test` đạt **19/19 tests (174 assertions)** trên MySQL `furniture_test`, `./vendor/bin/pint --test` **PASS (57 files)**, `php artisan route:list` **68 routes**.
- Việc còn mở của TV1: TASK 6 (Admin Sản phẩm, Danh mục, Mã giảm giá & `CouponService`), TASK 7 & 8 (Full test suite/RBAC matrix & hoàn thiện CI/CD + Cloud Run).

## 2026-12-10 — TV1 hoàn tất TASK 6 (Admin Sản phẩm, Danh mục, Mã giảm giá & CouponService)

- Thay toàn bộ các màn `admin.placeholder` của `/admin/products*`, `/admin/categories*`, `/admin/vouchers*` bằng CRUD thật (`Admin\ProductController`, `Admin\CategoryController`, `Admin\VoucherController`) dưới `auth`, `active`, `admin`, `throttle:admin-write`, `CategoryPolicy`/`ProductPolicy`/`CouponPolicy` và `Save*Request` (`Rule::unique()->ignore(...)`), phân trang 15 trên layout `layouts.admin`.
- Bàn giao `App\Services\CouponService` (`validateAndCalculate`, `redeemInTransaction` có `lockForUpdate()`) thao tác trên bảng `coupons` cho TV2 tích hợp giỏ hàng & checkout.
- `AdminCatalogService` xử lý tự sinh slug duy nhất, chặn xóa danh mục còn sản phẩm, bảo vệ không xóa cứng sản phẩm đã có `order_items`, upload nhiều ảnh (`jpg,jpeg,png,webp`, cấm SVG/ảnh giả, làm sạch EXIF qua GD, lưu file trước transaction / xóa khi lỗi / xóa ảnh cũ sau commit), xóa cache Storefront (`CacheKeys::storefrontKeys()`), ghi audit log, và tách cầu nối `StockService::adjustByAdmin(...)` / `product_stock_movements` (`admin_adjustment` có `lockForUpdate()`).
- Bằng chứng kiểm chứng: `php artisan test` đạt **23/23 tests (242 assertions)** trên MySQL `furniture_test`, `./vendor/bin/pint --test` **PASS (69 files)**, `php artisan route:list` **80 routes**.
- Việc còn mở của TV1: TASK 7 & TASK 8 (Tổng kết full Unit/Feature/RBAC Matrix + hoàn thiện CI audit, `Dockerfile.production` và `deploy-gcp.yml` cho Google Cloud Run).

## 2026-12-10 — TV1 hoàn tất TASK 7 & TASK 8 (Kiểm thử tổng thể, Ma trận RBAC, CI/CD & Cloud Run Readiness)

- Mở rộng bộ kiểm thử của TV1 lên **30 tests (412 assertions)** trên MySQL 8.0 `furniture_test`: thêm `CouponServiceUnitTest`, `RevenueCalculationServiceUnitTest` (chứng minh không nhân đôi doanh thu gộp khi một đơn có nhiều yêu cầu hoàn tiền), `NewsletterRateLimitTest` (`HTTP 429`), và `Tv1RbacMatrixTest` kiểm chứng allow/deny cho cả 4 đối tượng (`guest`, `customer` active, `admin` bị khóa, `admin` active) trên toàn bộ 20 endpoint của TV1.
- Nâng cấp `.github/workflows/ci.yml` tích hợp `composer audit --no-interaction`, `npm audit --audit-level=high`, và job `docker-production-build` kiểm chứng `Dockerfile.production` (multi-stage Apache + PHP 8.3 + OPcache lắng nghe `${PORT:-8080}`, không chạy `php artisan serve`, không chứa `.env`).
- Tạo `.dockerignore`, cập nhật `.gitignore` chặn `gha-creds-*.json`, và bàn giao `.github/workflows/deploy-gcp.yml` (xác thực Google Cloud qua OIDC / Workload Identity Federation, cổng duyệt `production` GitHub Environment, chỉ chạy từ `main` sau khi `CI` xanh, có chốt chặn an toàn khi chưa cấp tài nguyên tính phí).
- Toàn bộ 8/8 mục công việc của Thành viên 1 trong `PROMPT_BE_FURNITURESHOP_V3.docx` đã hoàn tất và được ghi nhận đầy đủ bằng chứng.

## 2026-12-10 — TV2 / TASK 1: Khảo sát và Enum chuẩn hóa — Đang làm

- Tạo `OrderStatus`, `PaymentStatus`, `PaymentMethod`, `CancelledBy` theo giá trị schema hiện có; `OrderStatus` cung cấp `label()` và các bước vận chuyển hợp lệ qua `allowedNext()`.
- Schema chưa có cờ đối soát cho IPN trả paid sau hủy/hết hạn, nên thêm migration mới `2026_12_10_000001_add_reconciliation_flag_to_payments_table.php`; callback lưu `needs_reconciliation=true` cùng trạng thái `refund_pending`.
- Cập nhật `Payment` cast/fillable và các contract trong backend/shared README. Không đổi route, không sửa migration cũ, không đổi `CancellationService` signature. Frontend contract không đổi.
- Kiểm tra hiện tại: rà soát migration/schema và các luồng callback/hủy; `php -l` các file PHP liên quan và `git diff --check` đạt. PHPUnit và xác minh migration trên MySQL `furniture_test` còn chờ.

## 2026-12-13 — TV2 / TASK 7: Kiểm thử module Cart, Checkout, Payment và Account

- Thêm Unit/Feature tests cho enum/chuyển trạng thái, phép tính tiền minor units, guest cart merge và ownership, checkout/coupon/idempotency/rollback, callback IPN, timeout/hủy/hoàn kho, hồ sơ/địa chỉ và RBAC.
- Bằng chứng trên MySQL `furniture_test`: Task 7 **30 tests (175 assertions)**; full suite **60 tests (600 assertions)**; Pint, PHP lint và `git diff --check` đạt.
- Không đổi contract; không sửa migration cũ, không chạy `migrate:fresh`, không sửa `routes/web.php`. Route coupon apply/remove vẫn chờ TV1 ghép; chưa có browser hoặc multi-process concurrency test.

## 2026-12-11 — TV3 TASK 2 cập nhật: ghép guest lookup routes

- Sau khi kiểm tra nhánh, route GET `/orders-lookup` vẫn là closure và route POST chưa được đăng ký. Đã ghép GET tới `OrderLookupController@index` và POST tới `OrderLookupController@verify` với `throttle:orders-lookup`; không đổi URI/field/schema contract.
- Form tra cứu chuyển sang dùng named route `orders.lookup.verify`; thêm `CustomerOrderAndLookupTest` cho route binding/throttle, lookup và che PII, session verification, ownership đơn và luồng hủy.
- Kiểm tra cú pháp PHP và `git diff --check` pass. Chưa chạy test/route:list trong Docker do Docker API không khả dụng trong phiên Codex. Task 2 còn chờ Enum `OrderStatus` của TV2 và kiểm thử MySQL `furniture_test`.

## 2026-12-11 — TV3 TASK 2 cập nhật: dùng OrderStatus Enum của TV2

- Sau khi TV2 merge Enum vào `main` (commit `398a87b`), cập nhật `App\Support\OrderStatusDisplay::labels()` dùng `App\Enums\OrderStatus::cases()` và `label()` thay cho danh sách status tạm.
- Bộ lọc và View orders nay dùng chung status contract; không đổi schema hay URI. Task 2 vẫn chờ chạy test mới/full suite trên MySQL `furniture_test` trước khi đóng hoặc chuyển sang Task 3.

## 2026-12-11 — TV3 hoàn tất TASK 2: đơn khách và tra cứu vãng lai

- Nối `OrderStatusDisplay` với Enum TV2 và route guest lookup GET/POST; sửa `OrderController` dùng `Gate::authorize()` phù hợp base Controller hiện tại.
- Xác minh Docker: `CustomerOrderAndLookupTest` 5 passed (37 assertions), full suite 35 passed (462 assertions), Pint 3 files PASS và `route:list --name=orders.lookup` đăng ký đủ GET/POST.
- Không đổi schema. Cập nhật phase 05, backend design và progress tracker; tại thời điểm ghi nhận Task 3 chưa bắt đầu, xem entry Task 3 phía dưới.

## 2026-12-11 — TV3 hoàn tất TASK 3: đổi trả, hoàn tiền và đánh giá

- Không cần migration mới: schema hiện có hỗ trợ nhiều yêu cầu trên một đơn, dòng sản phẩm/số lượng, ảnh, trạng thái, phản hồi admin và refund amount; không tạo lại unique constraint cho return_requests.order_id.
- Ảnh bằng chứng mới được lưu private; thêm route orders.returns.evidence chỉ chủ đơn hoặc admin active xem được, đồng thời hỗ trợ đọc dữ liệu path cũ có kiểm quyền.
- Kiểm thử chứng minh nhiều request không vượt số lượng đã mua, không ghi stock ở request/approval/received/inspected, chỉ ghi movement ở inspected → completed; review sai đơn/chưa giao bị từ chối, review trùng trả validation.
- Bằng chứng Docker: 4 test mục 3 passed (53 assertions), toàn bộ suite 39 passed (515 assertions), Pint PASS. Ghi nhận tại phase 05, shared/frontend design, route contract và backend progress.
