# 04 — Testing

Lưu test plan, checklist hồi quy, kết quả kiểm thử và phép đo query/performance. Ghi môi trường, lệnh, dữ liệu kiểm tra và phần chưa được xác minh; lint không thay thế kiểm thử nghiệp vụ.

## Database an toàn cho PHPUnit

Test suite chỉ được chạy với MySQL và database riêng có tên kết thúc bằng `_test`. `phpunit.xml` ép `DB_CONNECTION=mysql` và `DB_DATABASE=furniture_test`; `tests/TestCase.php` kiểm tra hai điều kiện trước `parent::setUp()`, nên Laravel không boot hoặc chạy migration nếu cấu hình trỏ sang database khác. Không đổi test suite sang SQLite vì migrations của dự án có SQL MySQL-specific.

Tạo DB và quyền riêng một lần trên MySQL Docker (không xóa hay làm mới database `furniture`):

```powershell
docker compose exec db mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS furniture_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON furniture_test.* TO 'furniture'@'%'; FLUSH PRIVILEGES;"
```

Sau khi DB test đã có, chạy test trong container app để dùng cùng network và cấu hình Docker:

```powershell
docker compose exec app php artisan test
```

Nếu cấu hình DB không phải MySQL hoặc tên database không kết thúc `_test`, test sẽ dừng trước khi framework có thể migrate. Không chạy `migrate:fresh` trên database phát triển.
