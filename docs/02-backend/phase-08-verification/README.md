# Backend phase 08 — Verification and handoff

Tổng hợp xác minh từ các phase backend: Feature tests trên DB test, Pint/audit, route list/cache, `EXPLAIN`, query budget, transaction/concurrency, browser flow và route contracts. Không đánh dấu task đạt chỉ từ việc code tồn tại; ghi command, môi trường, kết quả và phần chưa chạy vào dated record theo `../PHASE_UPDATE_TEMPLATE.md`.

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
