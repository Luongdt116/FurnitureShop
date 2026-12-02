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
