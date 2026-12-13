# Backend phase 02 — Auth and account

Phạm vi: đăng nhập/đăng ký, khôi phục mật khẩu, hồ sơ, địa chỉ, quyền sở hữu dữ liệu và middleware trạng thái tài khoản. TV2 phụ trách controller/service của khu vực này; contract dùng chung cần được chốt với TV1.

## Task implementation records

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.

## 2026-12-13 — TV2 / TASK 7: Kiểm thử Auth, hồ sơ và địa chỉ — Đạt

- File kiểm thử tạo mới: `tests/Feature/Account/AccountAndRbacTest.php`, `tests/Support/CreatesTv2Fixtures.php`.
- Luồng kiểm thử: HTTP request → middleware auth/active → FormRequest/Policy → Account/Address controller → User/UserAddress DB; kiểm tra hồ sơ chỉ cần mật khẩu hiện tại khi email đổi, bỏ qua role/active gửi từ client, địa chỉ mặc định/giới hạn 10 địa chỉ và từ chối IDOR.
- Route/schema/service contract: không đổi contract; không sửa `routes/web.php`.
- Bằng chứng: `docker compose exec app php artisan test tests/Feature/Account/AccountAndRbacTest.php` chạy trong bộ Task 7; toàn bộ suite đạt **60 tests (600 assertions)** trên MySQL `furniture_test`.
- Còn thiếu: không kiểm tra thao tác bằng browser trong lượt này.
- Bước tiếp theo: giữ nguyên route contract hiện tại; TV1 tích hợp các route closure theo tài liệu route contract khi ghép nhánh.
