# Thiết kế dùng chung

## Nguồn sự thật

- Database/schema: `database/migrations/` và các Model hiện có; không dựng lại schema bằng SQL.
- UI/route contract: `docs/01-system-design/frontend/README.md` và `docs/features/team-integration/route-contracts/`.
- Backend boundaries/MVC: `docs/01-system-design/backend/README.md`.
- Trạng thái từng mục: `docs/features/team-integration/progress/progress-backend.md` và `docs/03-frontend/progress-frontend.md`.

## Cách ghi nhận thay đổi xuyên nhóm

Khi task thay đổi route, enum, service signature, database field, status, file upload, auth/ownership hoặc webhook:

1. Cập nhật tài liệu chuyên môn ở `backend/` hoặc `frontend/`.
2. Cập nhật route/service/schema contract liên quan trong route contracts hoặc tài liệu backend.
3. Ghi entry có ngày trong `../CHANGELOG.md`, nêu task/member, quyết định, file thực sự sửa/tạo, consumer bị ảnh hưởng, kiểm tra và việc còn mở.
4. Cập nhật progress tracker tương ứng; nếu không đổi hợp đồng, ghi rõ điều đó.

Không xóa entry cũ; thêm entry mới để người tiếp tục có thể hiểu trạng thái và lý do thay đổi.


## Hợp đồng FE–BE đã chốt cho prompt V3

- Checkout hiện gửi `idempotency_key`, `recipient_name`, `phone`, `province`, `district`, `ward`, `address_line`, `note` và `payment_method` (`cod` hoặc `online_demo`; từ chối phương thức không có trong form FE hiện tại). Backend xác thực đăng nhập, tính lại giá/tồn kho ở server, và lưu snapshot địa chỉ từ các trường này; không bắt buộc `address_id` vì form hiện tại không gửi trường đó. Địa chỉ đã lưu có thể dùng để điền sẵn mà không đổi bố cục.
- Form đổi trả hiện gửi đúng một file tùy chọn tên `evidence`, ảnh JPEG/PNG/WebP tối đa 4 MB; Backend validate cùng hợp đồng và lưu ảnh mới ở vùng private. Dùng cột `return_requests.evidence_image` hiện có nếu đủ; chỉ thêm schema sau khi xác minh thật sự thiếu, giữ khả năng đọc an toàn dữ liệu legacy.
- Nhận xét đánh giá giới hạn 1.000 ký tự ở cả `maxlength` phía Blade và validation server.
- Kiểm thử chạy bằng MySQL trên `furniture_test`; `Tests\TestCase` dừng trước khi boot/migrate nếu connection không phải MySQL hoặc tên DB không kết thúc `_test`.
