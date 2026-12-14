# Tiến độ thành viên 3

Cập nhật: 13/12/2026

## Trạng thái

| Mục | Trạng thái | Ghi chú |
| --- | --- | --- |
| 1. Nhận layout và thống nhất route contract | Hoàn thành | Route contract và quy ước giao diện được ghi tại `../route-contracts/route-contract-member-1.md`. |
| 2. Đơn hàng khách | Đã triển khai | Danh sách/chi tiết đơn, snapshot sản phẩm và giá, địa chỉ, payment, lịch sử, tracking, hủy có lý do và thời hạn thanh toán. Timeout xử lý bằng scheduler và `CancellationService`. |
| 3. Đổi trả, hoàn tiền, đánh giá | Đã triển khai | Có thể tạo nhiều yêu cầu trên một đơn; kiểm tra quyền sở hữu và số lượng; hỗ trợ lý do, ảnh bằng chứng, trạng thái/phản hồi admin; đánh giá gắn với đơn đã giao. `refund_amount` được yêu cầu khi hoàn tất loại refund. |
| 4. Admin đơn hàng và người dùng | Đã triển khai | Có lọc/tìm kiếm/phân trang, chi tiết đơn, payment, trạng thái, tracking, lịch sử; quản lý role/trạng thái người dùng với middleware admin. |
| 5. Chatbot + Gemini | Đạt theo xác nhận người dùng | Widget Shadow DOM, form tiêu chí, webhook Gemini server-side/fallback DB, thẻ sản phẩm và lưu history/card đã được triển khai; đã sửa nối ngữ cảnh câu trả lời ngân sách/chất liệu. PHPUnit tự động chuyển sang mục 6; provider key thật không cần cho CI. Chi tiết tại `docs/02-backend/phase-07-chatbot/README.md`. |
| 6. Unit/API/Feature tests + RBAC | Đạt; CI đã xác minh cục bộ | Đã thêm test provider Gemini, webhook/lịch sử thẻ sản phẩm và ma trận RBAC admin TV3. Full suite Docker PHP 8.3.37 + MySQL `furniture_test`: 57 passed (660 assertions); Pint toàn repo PASS (140 files), hai migration cũ đã chạy được loại khỏi lint bằng `pint.json` mà không chỉnh sửa. Composer checks, Vite build, production image build và loại trừ `.env` đều PASS. Sửa `.dockerignore` để bỏ cache Laravel dev tham chiếu Pail khỏi image `--no-dev`. Chưa chạy browser E2E/concurrency/load/EXPLAIN. Chi tiết: `docs/02-backend/phase-08-verification/README.md`. |

## Tồn kho đổi trả

- Không thay đổi tồn khi gửi, duyệt, nhận hoặc kiểm tra yêu cầu.
- Khi admin chuyển yêu cầu từ `inspected` sang `completed`, `ReturnInventoryService` cộng số lượng được chấp nhận vào tồn kho và ghi biến động `return_restocked` theo từng dòng yêu cầu.
- Migration `2026_11_26_000002_add_return_restock_movement_support` đã được chạy thành công trong Docker. Khóa duy nhất theo `return_request_item_id` giúp ngăn ghi biến động lặp cho cùng dòng đổi trả.
- `CancellationService` của thành viên 2 hoàn tồn kho cho đơn bị hủy dựa trên biến động trừ kho và chống ghi lặp. Controller admin/khách không tự cập nhật stock.
- `orders.payment_expires_at` là nguồn hạn thanh toán chính; `payments.payment_expires_at` được đồng bộ cùng thời điểm để phục vụ dữ liệu payment.

## Kiểm tra và giới hạn hiện tại

- Đã kiểm tra cú pháp PHP và `git diff --check`.
- Đã xác nhận migration ở trạng thái `Ran` và route `admin.returns.update` được bảo vệ bởi `auth` và `admin`.
- Chưa chạy kiểm thử tự động hoặc kiểm tra toàn bộ luồng giao diện end-to-end.
- Hoàn tiền hiện được ghi nhận bằng trạng thái và `refund_amount`; chưa tích hợp lệnh hoàn tiền qua cổng thanh toán.
- Chatbot dùng dữ liệu catalog và policy đang có; chính sách vận chuyển trong nội dung hiện tại chưa thống nhất về ngưỡng miễn phí nên chatbot nói rõ điểm chưa nhất quán thay vì tự chọn một điều kiện.
- Migration `2026_11_26_000003_add_metadata_to_chat_messages` đã chạy thành công; route `chat.webhook` đã đăng ký và Blade templates đã biên dịch thành công.


## Delta cuối kỳ 2026-12-09

TV3 nhận thêm form tư vấn trong chat widget và Gemini server-side. Cần cập nhật route contract, FE progress, Unit/API tests bằng `Http::fake()` và không ghi hoàn thành trước khi kiểm tra lỗi provider/fallback/product IDs.

## Cập nhật 2026-12-14 — TV3 TASK 6

Đã hoàn tất kiểm thử tự động module trên `furniture_test`: 57 tests, 660 assertions, toàn bộ pass. Có test bảo vệ Gemini config/host, 429/5xx/timeout, PII/key leakage, product cards/history, quyền phiên chat, limiter, RBAC admin, luồng hủy/trạng thái và query budget. Không đổi route/schema. Pint toàn dự án PASS (140 files); hai migration cũ đã chạy được loại khỏi lint trong `pint.json` mà không chỉnh sửa. Browser E2E, concurrency/load và EXPLAIN production-like vẫn chưa được xác minh.
