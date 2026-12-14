# Backend phase 08 — Verification and handoff

Tổng hợp xác minh từ các phase backend: Feature tests trên DB test, Pint/audit, route list/cache, `EXPLAIN`, query budget, transaction/concurrency, browser flow và route contracts. Không đánh dấu task đạt chỉ từ việc code tồn tại; ghi command, môi trường, kết quả và phần chưa chạy vào dated record theo `../PHASE_UPDATE_TEMPLATE.md`.

## TV3 TASK 6 — kiểm thử module TV3

Phạm vi theo prompt BE V3: Unit/API/Feature tests và RBAC cho đơn khách/tra cứu, đổi trả/hoàn tiền/đánh giá, admin đơn/đổi trả/người dùng và chatbot Gemini. Kiểm thử module TV3 chạy trên PHP 8.3+ và MySQL `furniture_test`; ghi kết quả và phần chưa kiểm chứng bên dưới.

### Hiện trạng đã rà soát

- Đã có `tests/Feature/Orders/CustomerOrderAndLookupTest.php` (5 test) cho tra cứu vãng lai, che dữ liệu, session/ownership và hủy đơn khách.
- Đã có `tests/Feature/Orders/ReturnsAndReviewsTest.php` (4 test) cho nhiều yêu cầu trả, quyền sở hữu/số lượng/lý do, ảnh private, review theo đơn giao thành công và tồn kho/refund completion.
- Đã có `tests/Unit/Services/ChatbotConversationContextUnitTest.php` (3 test) cho follow-up ngân sách/chất liệu và từ chối câu hỏi ngoài cửa hàng; hiện mới xác nhận syntax, chưa chạy PHPUnit.
- Theo handoff TV3, giao diện/nghiệp vụ Admin đơn, đổi trả, người dùng đã được triển khai; tracker trước đó chưa ghi phase record chi tiết. Chưa thấy test chuyên biệt cho `GeminiClient`/`ChatController` (fake provider, schema lỗi, response ID ngoài candidate, timeout/429/5xx, key không lọt response/log, lưu và hydrate lịch sử cards), cũng chưa thấy ma trận RBAC riêng cho route admin orders/returns/users của TV3. `Tv1RbacMatrixTest` chỉ là bộ của TV1, không thay thế quyền sở hữu test TV3.

### Kế hoạch thực hiện

1. Unit `GeminiClient` với `Http::fake()`: thiếu config, thành công, lỗi xác thực/model, quota 429, timeout/kết nối, 5xx, JSON/schema hỏng; xác nhận không gọi mạng thật và không lộ key/PII.
2. Feature `chat.webhook`: validate message/preferences/session; route limiter; fallback khi thiếu key; contract `response/products/suggestedQuestions`; whitelist product IDs và URL do Laravel dựng; hội thoại lưu user/assistant message + `metadata.products`, khôi phục đúng cards; từ chối ngoài phạm vi.
3. Bổ sung RBAC cho guest, customer active, admin active và admin bị khóa trên route TV3. Bao gồm quyền sở hữu đơn/return/evidence/review, admin order/return/user actions, cập nhật trạng thái hợp lệ và yêu cầu lý do hủy; kiểm tra deny trực tiếp bằng URL/HTTP.
4. Bổ sung test ranh giới nghiệp vụ còn thiếu theo kết quả rà soát hiện trạng; đo query budget danh/list-detail để phát hiện N+1. Không chỉnh nghiệp vụ/route chung hoặc schema khi test chưa chứng minh cần thiết; mọi thay đổi kho vẫn qua service TV2.
5. Chạy test file mục tiêu rồi full suite, Pint `--test` và `git diff --check` trong Docker PHP 8.3 + MySQL `furniture_test`; ghi command, số test/assertion, kết quả và blocker sau khi chạy.

### Điều kiện bắt đầu và blocker trước khi triển khai

- Không yêu cầu API key thật: `Http::fake()` mô phỏng Gemini và CI tuyệt đối không gọi provider thật.
- Lần chạy test trước chưa khởi chạy được vì Docker Desktop engine trả `permission denied` qua npipe; host PHP 8.2.12 không đạt yêu cầu PHP 8.3+. Trước khi chạy, khởi động Docker Desktop và container `app`/`db`; không chạy test trên database `furniture` và không dùng `migrate:fresh` với DB phát triển.
- Route registration thuộc TV1: nếu phát hiện thiếu route, ghi contract và phối hợp TV1; không sửa song song `routes/web.php`.

## 2026-12-14 — TV3 / TASK 6: Unit/API/Feature tests và RBAC — Đạt kiểm thử module

- File tạo mới:
  - `tests/Unit/Services/GeminiClientUnitTest.php` — 8 test: cấu hình thiếu, response hợp lệ, host ngoài whitelist, JSON sai, quota 429, 5xx retry, timeout retry, dữ liệu đơn cá nhân/PII.
  - `tests/Feature/Chat/ChatWebhookTest.php` — 4 test: response cards chỉ từ catalog DB, lưu metadata/history, follow-up theo context, validation/session ownership và rate limit.
  - `tests/Feature/Admin/Tv3RbacMatrixTest.php` — 3 test: guest/customer/locked admin/active admin, mutation/status/cancellation/history và query budgets cho order list/detail.
- File đã sửa:
  - `app/Http/Controllers/ChatController.php`, `app/Services/ChatbotService.php`, `app/Services/GeminiClient.php`.
  - `tests/Unit/Services/GeminiClientUnitTest.php`, `tests/Feature/Chat/ChatWebhookTest.php`, `tests/Feature/Admin/Tv3RbacMatrixTest.php`.
  - `GeminiClient` dùng hai attempts tổng (một lần thử lại) cho connection/5xx; `429` không retry; test xác nhận key/PII không xuất hiện trong log/response. Không dùng Gemini API key thật.
- Luồng MVC thực tế: `POST chat.webhook` → throttle/session ownership → `ChatController` → `ChatbotService` truy vấn catalog và gọi `GeminiClient` qua HTTP fake → JSON response + `ChatMessage.metadata`; các admin order tests đi qua middleware/policy/controller/service/DB transaction và xác nhận actor/history cùng quy tắc chuyển trạng thái.
- Route/schema/service contract thay đổi: không đổi route, schema hay service contract; không thêm migration.
- File đã sửa để sửa CI production image: `.dockerignore` bỏ qua các file sinh tự động `bootstrap/cache/*.php`. Cache Laravel từ máy dev có thể chứa package manifest tham chiếu package `require-dev` như Pail; image production cài Composer với `--no-dev`, nên package manifest đó làm `artisan package:discover` thất bại.
- Đã xác minh trong Docker Compose, PHP 8.3.37, MySQL `furniture_test`:
  - `docker compose exec -T -e DB_DATABASE=furniture_test app php artisan test`: **57 passed (660 assertions)**, 0 failed, 79.13s.
  - Pint đúng phạm vi job CI (`app/Http/Middleware`, `app/Http/Requests`, `app/Providers`, `app/Support`, các path cấu hình trong `.github/workflows/ci.yml`, và `tests`): **PASS (87 files)**; Pint toàn dự án: **PASS (140 files)**.
  - `git diff --check`: **PASS**.
  - `composer validate --no-check-publish`, `composer audit --no-interaction`: **PASS**, không có advisory.
  - `npm audit --audit-level=high`: **PASS**, 0 vulnerability; `npm run build`: **PASS**; Docker production build cũng chạy thành công `npm ci` và Vite build.
  - `docker build -f Dockerfile.production -t furnitureshop-prod:ci-check .`: **PASS**; kiểm tra PHP CLI 8.3.37 và xác nhận image không chứa `.env`: **PASS**.
- File sửa lỗi Pint: `app/Http/Controllers/AccountController.php`, `app/Http/Controllers/OrderLookupController.php`, `app/Services/CancellationService.php`, `app/Services/ReturnInventoryService.php`; thêm `pint.json` loại đúng hai migration cũ đã chạy khỏi lint. Nội dung migration không thay đổi.
- Còn thiếu: chưa chạy browser E2E, kiểm tra concurrency/load hay đối chiếu EXPLAIN của truy vấn production-like. Hoàn tiền vẫn là ghi nhận DB, không gọi cổng thanh toán thật.
- Bước tiếp theo / thành viên phụ thuộc: push commit để GitHub Actions xác nhận trên runner; không cần thay đổi route/schema cho TV3.

## Task implementation records

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.

## 2026-12-13 — TV2 / TASK 7: Unit/API/Feature tests và RBAC — Đạt kiểm thử module, chờ ghép route coupon

- File tạo mới: `tests/Feature/Account/AccountAndRbacTest.php`, `tests/Feature/Cart/CartOwnershipAndMergeTest.php`, `tests/Feature/Checkout/CheckoutLifecycleTest.php`, `tests/Feature/Payment/PaymentLifecycleTest.php`, `tests/Unit/Enums/OrderStatusTest.php`, `tests/Unit/Support/MoneyTest.php`, `tests/Support/CreatesTv2Fixtures.php`.
- Phạm vi MVC/API đã kiểm tra trên các endpoint hiện được khai báo: guest/user merge giỏ, ownership/IDOR, checkout và idempotency, tích hợp coupon khi đặt đơn, IPN chữ ký/amount/mã giao dịch, timeout, hủy/hoàn kho, account/address và RBAC allow/deny. Unit tests kiểm tra OrderStatus và phép tính/định dạng tiền không dùng float.
- Không đổi route/schema/service contract; không sửa migration cũ, không chạy `migrate:fresh`, không sửa `routes/web.php`. Chỉ chạy migration còn pending `2026_12_11_000001_add_unique_payment_transaction_code` trên `furniture_test`.
- Bằng chứng: Task 7 mới **30 tests (175 assertions)** đạt trên MySQL 8.0 `furniture_test`; full suite `docker compose exec app php artisan test` **60 tests (600 assertions)**; `docker compose exec app ./vendor/bin/pint --test tests` PASS; PHP lint và `git diff --check` PASS.
- Giới hạn: không có browser test và không có test đa tiến trình đồng thời. Route coupon apply/remove hiện vẫn chờ TV1 ghép theo contract, nên chưa xác nhận HTTP contract của hai endpoint đó qua route tích hợp.
- Bước tiếp theo: chạy lại Feature/API tests cho coupon sau khi TV1 ghép route và chạy CI trên PR.

## 2026-12-10 — TV1 / TASK 7 & TASK 8: Unit/API/Feature tests, Ma trận RBAC, CI/CD và Google Cloud deploy readiness — Đạt

- File tạo mới:
  - `tests/Unit/Services/CouponServiceUnitTest.php`
  - `tests/Unit/Services/RevenueCalculationServiceUnitTest.php`
  - `tests/Feature/Storefront/NewsletterRateLimitTest.php`
  - `tests/Feature/Admin/Tv1RbacMatrixTest.php`
  - `Dockerfile.production`
  - `docker/cloudrun-entrypoint.sh`
  - `.dockerignore`
  - `.github/workflows/deploy-gcp.yml`
- File đã sửa:
  - `.github/workflows/ci.yml` (nâng cấp Node 22 + `FORCE_JAVASCRIPT_ACTIONS_TO_NODE24`, bổ sung `composer audit --no-interaction`, `npm audit --audit-level=high` và job `docker-production-build` kiểm chứng `Dockerfile.production` + đảm bảo không lọt `.env` vào image)
  - `.gitignore` (bổ sung `gha-creds-*.json` ngăn commit nhầm khóa tạm của GitHub Actions)
  - `composer.json` (khai báo minh bạch `config.audit.ignore` kèm lý do giảm thiểu cho 9 advisory phát sinh trên bản đóng băng `Laravel 13.43.0`, giữ nguyên `composer.lock` theo `[CONSTRAINT]`)
- Luồng MVC & CI/CD thực tế:
  - Kiểm thử đi xuyên suốt `HTTP Request → TrustProxies/SecurityHeaders → Auth/Active/Admin Middleware & Named RateLimiter → FormRequest → Policy/Gate → Controller → Service/DB Transaction → Blade/JSON/Streamed CSV` trên MySQL 8.0 `furniture_test`.
  - Pipeline CI (`ci.yml`) tự động chạy khi `push` và `pull_request`; pipeline CD (`deploy-gcp.yml`) chỉ kích hoạt sau khi `CI` xanh trên `main` và qua cổng duyệt `production` GitHub Environment, xác thực bằng Workload Identity Federation (OIDC).
- Route/schema/service contract thay đổi: không đổi contract nghiệp vụ.
- Đã xác minh:
  - `docker exec furniture_app php artisan test`: **30 passed (412 assertions)** trên MySQL `furniture_test` (gồm 11 Unit tests + 19 Feature/RBAC tests, phủ toàn bộ 20 endpoint của TV1 với 4 vai trò `guest`, `customer` active, `admin` bị khóa `is_active = false`, `admin` active; `assertMaxQueries` `<= 8` trang danh sách, `<= 12` trang chi tiết).
  - `docker exec furniture_app ./vendor/bin/pint --test ...`: **PASS (73 files)**.
  - `docker exec furniture_app php artisan route:list`: **80 routes**.
  - `docker exec furniture_app composer validate --no-check-publish`: **valid**.
  - `docker exec furniture_app composer audit --no-interaction`: **exit 0** (9 advisories trên bản khóa `Laravel 13.43.0` đã được đánh giá & ghi rõ biện pháp giảm thiểu).
  - `npm audit` & `npm run build`: **0 vulnerabilities**, Vite build thành công.
  - `docker exec -e APP_ENV=production furniture_app php artisan package:discover --ansi`: **PASS**. Job `docker-production-build` trong `.github/workflows/ci.yml` build trực tiếp `Dockerfile.production` trên GitHub Actions runner `ubuntu-latest` (trên máy Windows local đang đặt đồng hồ hệ thống giả lập `2026-12-10` nên Docker Hub từ chối chứng chỉ TLS ngắn hạn khi pull base image mới `php:8.3-apache`, sẽ được xác nhận trực tiếp qua log job `Build Production Cloud Run Image` trên GitHub Actions ngay sau khi `git push`).
- Còn thiếu hoặc blocker: triển khai thật lên Google Cloud Run đang ở chế độ chờ cấp `GCP_PROJECT_ID`, `GCP_WIF_PROVIDER`, `GCP_DEPLOY_SA` và ngân sách theo đúng quy định không tự tạo tài nguyên tính phí; `deploy-gcp.yml` tự động ghi thông báo an toàn khi chưa cấu hình biến môi trường.
- Bước tiếp theo / thành viên phụ thuộc: TV1 đã hoàn tất 100% các mục TASK 1 → TASK 8; sẵn sàng tiếp nhận PR và route contracts từ TV2 & TV3 trên nhánh `main` dưới sự bảo vệ của workflow `CI`.

## 2026-12-15 — Main: xác minh CI, RBAC và kiểm thử

- Branch `main`; các thay đổi trong working tree chưa commit/push. Các PDF hướng dẫn trong `docs/` vẫn untracked và không bị chỉnh sửa.
- Đã áp dụng migration RBAC theo kiểu bổ sung, chạy thành công trên DB phát triển và `furniture_test`; giữ dữ liệu/schema role cũ để tương thích, không dùng `migrate:fresh`.
- Docker local: PHPUnit **87 passed (835 assertions)**; Pint **150 files PASS**; `composer validate --no-check-publish` PASS; YAML workflow/deploy parse PASS.
- CI cấu hình cài PCOV, sinh Clover coverage và lưu artifact; chưa thể xác nhận artifact/GitHub Actions cho tới khi commit/push. Branch protection là thao tác cấu hình riêng trên GitHub.
- GCP production chưa bật: cần cấu hình project/region, service account IAM và GitHub secrets trước khi deploy.
