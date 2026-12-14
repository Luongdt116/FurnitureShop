# 04 — Testing

Đánh giá cuối kỳ cần bằng chứng kiểm thử có thể chạy lại; không ghi “đã test” nếu chỉ mở trang bằng tay. Từng thành viên phải đọc hướng dẫn LMS về Unit Test và API Test, sau đó ghi mục hướng dẫn đã áp dụng trong phase record.

## Các lớp kiểm thử

- **Unit tests** (`tests/Unit/`): kiểm tra quy tắc/biến đổi thuần của service, enum, parser Gemini và chính sách tính toán bằng input/output xác định; dùng fake/mock ở boundary HTTP. Không gọi Gemini hoặc dịch vụ GCP thật.
- **API/Feature tests** (`tests/Feature/`): gửi request qua route/middleware/FormRequest/Policy/Controller, kiểm tra HTTP status, redirect/validation errors, JSON schema, CSRF, rate limit, ownership/IDOR và dữ liệu DB.
- **Integration/concurrency tests**: dùng MySQL `furniture_test` cho transaction, unique keys, khóa tồn kho, thanh toán/huỷ/hoàn kho đồng thời. Unit mocks không thay thế được các test này.
- **RBAC matrix**: guest, customer active, admin active; mỗi endpoint quan trọng cần ít nhất case cho phép và case bị từ chối. Tạo test truy cập URL/API trực tiếp, không chỉ test nút bị ẩn trên giao diện.

## Phân công kiểm thử

- TV1: catalog/search, coupon, dashboard/revenue/CSV, newsletter; workflow CI và Docker build.
- TV2: guest/customer auth, profile/address ownership, cart, checkout/idempotency, đồng thời tồn kho, payment/timeout/cancel.
- TV3: customer/admin order permissions, return evidence upload, refund/review, chatbot form + Gemini config thiếu/key lỗi/model lỗi, success/timeout/429/quota/5xx/malformed JSON/ID giả và history hydration; assert key không lọt vào response/log.

CI phải chạy trên pull request và push main: Composer validate/install; Pint check; Unit + Feature/API tests trên MySQL test service `furniture_test`; `npm ci`/`npm run build`; Composer/NPM audit; Docker production image build. Log GitHub Actions là bằng chứng; PR không merge khi CI đỏ. Không deploy từ PR.

## Database an toàn cho PHPUnit

Test suite chỉ chạy với MySQL và database riêng kết thúc bằng `_test`. `phpunit.xml` ép `DB_CONNECTION=mysql`, `DB_DATABASE=furniture_test`; `tests/TestCase.php` kiểm tra trước khi Laravel boot. Không chạy test vào `furniture` hoặc SQLite vì migrations có SQL MySQL-specific. Cách tạo DB riêng và lệnh chạy nằm ở phần sau của tài liệu này.

```powershell
docker compose exec db mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS furniture_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON furniture_test.* TO 'furniture'@'%'; FLUSH PRIVILEGES;"
docker compose exec app php artisan test
```

Không chạy `migrate:fresh` trên database phát triển. Khi ghi kết quả, nêu lệnh, môi trường, commit SHA, test count/pass/fail, hạn chế và liên kết run CI.

## Bằng chứng kiểm thử đã bàn giao của TV1 (2026-12-10)

- **Môi trường:** Docker Compose MySQL 8.0 (`furniture_test`), PHP 8.3.x (`furniture_app`) & GitHub Actions `ubuntu-latest` (`.github/workflows/ci.yml`, lịch sử từ CI Run `#1` commit `60457fe`, `#2` commit `f0a4c21` trở đi).
- **Lệnh thực thi:** `docker compose exec app php artisan test` và `./vendor/bin/pint --test`.
- **Kết quả TV1:** **30 tests passed (412 assertions)**, Pint **PASS (73 files)**:
  - *Unit tests:* `FoundationSupportTest` (`CacheKeys`, `SqlLike`, `WhitelistsQueryParams`), `CsvSanitizerTest`, `CouponServiceUnitTest`, `RevenueCalculationServiceUnitTest` (xác minh không nhân đôi doanh thu gộp khi 1 đơn có nhiều yêu cầu hoàn tiền).
  - *Feature & Query Budget tests:* `SecurityAndFoundationTest`, `StorefrontModuleTest` (`assertMaxQueries(8)` trang chủ/catalog, `assertMaxQueries(4)` suggestions, `assertMaxQueries(12)` chi tiết sản phẩm, tồn kho realtime không cache, ẩn trả `404`), `PublicPagesAndNewsletterTest`, `NewsletterRateLimitTest` (`HTTP 429`), `DashboardAndRevenueReportTest` (giới hạn 366 ngày, streaming CSV BOM + chống CSV injection), `AdminCatalogAndCouponTest` (upload PNG nhị phân, chặn SVG/ảnh giả, cầu nối `product_stock_movements` `admin_adjustment`, `CouponService::redeemInTransaction` `lockForUpdate()`).
  - *RBAC Matrix:* `Tv1RbacMatrixTest` kiểm chứng truy cập trực tiếp HTTP trên toàn bộ **20 endpoint của TV1** với đủ 4 trạng thái `guest` (`302 /login`), `customer` active (`403`), `admin` bị khóa `is_active = false` (`403`), và `admin` active (`200`/`302`).

## Bằng chứng kiểm thử module TV3 (2026-12-14)

- **Môi trường/lệnh:** Docker Compose, PHP 8.3.37 và MySQL riêng `furniture_test`; `docker compose exec -T -e DB_DATABASE=furniture_test app php artisan test`.
- **Kết quả:** full suite **57 passed (660 assertions)**. Các test TV3 gồm `GeminiClientUnitTest` (8), `ChatWebhookTest` (4), `Tv3RbacMatrixTest` (3), cùng test orders/lookup, returns/reviews và chatbot context hiện hữu.
- **Phạm vi đã kiểm tra:** fallback khi thiếu cấu hình, host provider bị chặn, payload/PII/key, timeout và 5xx retry, quota 429, response lỗi, product IDs được kiểm chứng, metadata cards được lưu, context follow-up, session ownership, rate limit, truy cập admin theo role/trạng thái, lý do hủy/chuyển status và query budgets.
- **Chất lượng/CI:** Pint đúng scope `.github/workflows/ci.yml` đạt (**87 files**), Pint toàn dự án đạt (**140 files**, cấu hình loại hai migration đã chạy), `git diff --check`, Composer validate/audit, `npm audit` (0 vulnerabilities), Vite build và production Docker build đều đạt. Image dùng Composer `--no-dev`, xác nhận chạy PHP 8.3.37 và không chứa `.env`.
- Không chỉnh nội dung hai migration cũ đã chạy; chỉ định rõ chúng trong `pint.json` để bỏ khỏi kiểm tra định dạng.
- Không cần Gemini API key thật; `Http::fake()` được dùng để tránh gọi provider bên ngoài. Browser E2E, concurrency/load và `EXPLAIN` production-like chưa nằm trong bằng chứng của lượt này.

## RBAC/CI/CD bổ sung theo hướng dẫn LMS (2026-12-15)

- RBAC Laravel hiện có Role, Permission, `role_user`, `role_permissions`; migration chuyển role hiện có sang pivot, role `admin` được seed bộ quyền quản trị theo từng hành động. Các route admin kiểm tra permission bằng middleware server-side; Policy/Gate tiếp tục bảo vệ báo cáo và ownership. `EnsureAdmin` vẫn là cổng vào admin, permission mới quyết định quyền theo chức năng. UI chỉ được ẩn control theo quyền để hỗ trợ trải nghiệm, không thay middleware/Policy.
- Thay đổi role vẫn phải giữ tối thiểu một admin hoạt động, chặn tự khóa/tự hạ quyền và ghi audit log ai thay quyền gì cho ai. Test phải gồm allow và deny, bao gồm admin bị thiếu permission.
- Unit Test dùng PHPUnit/Laravel theo Arrange–Act–Assert; Unit test cô lập đơn vị bằng fake/mock ở boundary, Feature test kiểm tra route/database. CI cài PCOV, tạo `coverage.xml` và lưu artifact. Coverage là chỉ số quan sát, không đặt 100% làm điều kiện merge.
- CI chạy trên push/PR, lint toàn bộ PHP, validate/audit dependency, build assets, MySQL migration/test và build Docker production. CD chỉ sau CI xanh trên `main`; cần bật branch protection thủ công trên GitHub và kiểm tra status check `CI`.
- Trạng thái hiện tại được ghi ở `phase-08-verification/README.md`: migration, PHPUnit (87 passed/835 assertions), Pint (150 files) và Composer validation đã đạt tại local Docker; GitHub Actions/PCOV artifact và branch protection còn chờ push, GCP còn chờ cấu hình môi trường.
