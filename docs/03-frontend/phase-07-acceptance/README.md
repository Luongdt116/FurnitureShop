# Frontend phase 07 — Acceptance

## Mục tiêu và công việc

Regression tích hợp sau khi FE đã bàn giao: responsive, điều hướng/route names, validation, empty/error/success, quyền, pagination, form submission, chatbot cards và history. Đối chiếu FE tracker với BE tracker; ghi bằng chứng browser/test, không tự mở lại UI design nếu không có mismatch được xác nhận.

## File cần cập nhật

- Kết quả và ngày xác minh: `docs/03-frontend/progress-frontend.md`.
- Dependency/endpoint mismatch: `docs/features/team-integration/route-contracts/`.
- Test tự động (nếu có): `tests/Feature/` và các kiểm tra frontend hiện hữu; không ghi “đã kiểm thử” nếu chỉ mới đọc code hoặc chạy lint.

## Luồng kiểm tra MVC

Chạy browser request qua route thật → middleware → FormRequest/Policy → Controller/Service/Model → Blade/JSON → thao tác/feedback ở browser. Kiểm tra cả GET và POST/PATCH/DELETE; xác nhận server là nguồn trạng thái và dữ liệu. Ghi route, vai trò, bước thao tác, kết quả mong đợi/thực tế và ảnh/log/test id làm bằng chứng.
