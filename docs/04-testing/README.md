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
