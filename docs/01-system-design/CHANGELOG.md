# System design change log

Ghi thay đổi thiết kế và hợp đồng có ảnh hưởng tới phase tiếp theo. Đây là log nối tiếp; không dùng thay cho tracker task.

## 2026-12-02 — FE handoff và quy trình cập nhật BE

- Trạng thái: nhóm xác nhận FE hoàn tất và bàn giao cho BE.
- Cập nhật `frontend/README.md` thành bản đồ hệ thống FE: stack Blade/MVC, file layout/style/component, luồng theo phase, route/data contract và quy tắc UI Freeze.
- Tạo yêu cầu trong prompt BE để từng thành viên cập nhật phase README, tracker và design docs sau mỗi mục TASK; ghi file thật sự sửa/tạo, MVC flow, contract, evidence và bước kế tiếp.
- Mapping từng mục TV1/TV2/TV3 sang phase backend được ghi tại `docs/02-backend/README.md`; `PHASE_UPDATE_TEMPLATE.md` chuẩn hóa record để thành viên sau tiếp tục. Prompt yêu cầu cập nhật `backend/README.md` và changelog sau mỗi mục; cập nhật `shared/`/`frontend/` khi hợp đồng liên quan thay đổi.
- Nguồn kiểm tra: các View hiện có, route contract và prompt FE. Những ghi chú E2E/placeholder trước đó vẫn được giữ làm follow-up kỹ thuật, không được diễn giải thành thay đổi thiết kế.
