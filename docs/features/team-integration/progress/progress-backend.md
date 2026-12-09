# Tiến độ Backend theo PROMPT_BE_FURNITURESHOP_V3

Cập nhật khởi tạo: 2026-12-02  
Nguồn checklist: `docs/02-backend/phase-00-planning/PROMPT_BE_FURNITURESHOP_V3.docx`

## Cách ghi nhận

- Trước khi bắt đầu, đối chiếu từng mục với code, migrations và tài liệu tiến độ cũ. Trạng thái khởi tạo **Cần đối chiếu hiện trạng** không có nghĩa là chưa làm.
- Cập nhật ngay sau khi hoàn thành mỗi mục lớn `[TASK]`, không đợi xong toàn bộ prompt.
- Chỉ ghi **Đạt** khi có bằng chứng kiểm tra được (file/route/service, lệnh kiểm tra hoặc test phù hợp). Ghi **Đang làm**, **Chờ tích hợp** hoặc **Bị chặn** nếu chưa đủ điều kiện; nêu rõ phần còn thiếu.
- Mỗi lần cập nhật ghi ngày, bằng chứng và người cập nhật. Nếu mã nguồn hiện có đã hoàn thành một mục, xác minh lại rồi ghi nhận, không làm lại chỉ để khớp tracker.

## Điều kiện đầu vào FE

Prompt FE đã được phân bổ tại `docs/03-frontend/phase-01-setup/`; các phase và bằng chứng được theo dõi ở `docs/03-frontend/progress-frontend.md`. Prompt BE coi giao diện hiện tại là UI Freeze. Tracker FE ghi phase 01 đã bàn giao; các luồng còn lại đang chờ xác minh hoặc chưa hoàn thành, đặc biệt Admin Catalog và nghiệm thu end-to-end chatbot. Đối chiếu tracker FE khi tích hợp backend, không coi prompt FE đã đồng nghĩa toàn bộ FE đã được nghiệm thu.

## Thành viên 1 — Nền tảng, Storefront, báo cáo và Admin Catalog

| Mục TASK | Trạng thái | Cập nhật | File đã sửa/tạo, luồng MVC và bằng chứng / phần còn thiếu | Người cập nhật |
| --- | --- | --- | --- | --- |
| Khảo sát dự án và đối chiếu index | Cần đối chiếu hiện trạng | — | — | — |
| Nền tảng backend dùng chung | Cần đối chiếu hiện trạng | — | — | — |
| Storefront | Cần đối chiếu hiện trạng | — | — | — |
| Dashboard, báo cáo và CSV | Cần đối chiếu hiện trạng | — | — | — |
| Ghép routes, trang công khai và newsletter | Cần đối chiếu hiện trạng | — | — | — |
| Admin sản phẩm, danh mục và coupons | Cần đối chiếu hiện trạng | — | — | — |
| Unit/API/Feature tests, CI/CD và Google Cloud deploy readiness | Cần đối chiếu hiện trạng | — | — | — |

## Thành viên 2 — Giỏ hàng, Checkout, Payment, Tài khoản và Kho

| Mục TASK | Trạng thái | Cập nhật | File đã sửa/tạo, luồng MVC và bằng chứng / phần còn thiếu | Người cập nhật |
| --- | --- | --- | --- | --- |
| Khảo sát và Enum chuẩn hóa | Cần đối chiếu hiện trạng | — | — | — |
| Giỏ guest, gộp giỏ và coupon | Cần đối chiếu hiện trạng | — | — | — |
| Checkout và chống đặt vượt tồn | Cần đối chiếu hiện trạng | — | — | — |
| Thanh toán, timeout, CancellationService và StockService | Cần đối chiếu hiện trạng | — | — | — |
| Auth, hồ sơ, mật khẩu và địa chỉ | Cần đối chiếu hiện trạng | — | — | — |
| Cấp dữ liệu cho Checkout và Payment | Cần đối chiếu hiện trạng | — | — | — |
| Unit/API/Feature tests, RBAC và CI contract | Cần đối chiếu hiện trạng | — | — | — |

## Thành viên 3 — Đơn hàng, Returns, Reviews, Chatbot và Admin

| Mục TASK | Trạng thái | Cập nhật | File đã sửa/tạo, luồng MVC và bằng chứng / phần còn thiếu | Người cập nhật |
| --- | --- | --- | --- | --- |
| Khảo sát và migration ảnh bằng chứng | Đạt (khảo sát; không cần migration) | 2026-12-10 | Đã đối chiếu migration, ReturnRequest models, Order/Return/Review/Admin/Chat controllers, ChatbotService, ReturnInventoryService, form `orders/show`, filesystem config và widget `resources/js/chatbot/`: `evidence_image` nullable đủ lưu một path; order có thể có nhiều return request; index `(order_id,status)` và `user_id` đã tồn tại. Không đổi schema/contract. Controller hiện vẫn lưu ảnh ở `public`; private upload + route có Policy phải làm ở task triển khai đổi trả. Enum TV2 chưa có trong `app/Enums/`; cần xác nhận trước luồng trạng thái. Phase record: `docs/02-backend/phase-05-orders-returns-reviews/README.md`. | TV3 |
| Đơn khách và tra cứu vãng lai | Chờ TV1 + TV2 | 2026-12-10 | Đơn khách dùng scoped `user->orders()`, `OrderPolicy`, pagination 8, snapshot columns, `withCount`, `latestPayment()` và eager-loaded ordered history; hủy dùng FormRequest → Policy → `CancellationService::cancelByCustomer`. Guest lookup có controller/form/session 10 phút, normalize + `hash_equals`, limiter IP+code, masked PII/no payment. `php -l` sạch, `git diff --check` sạch; chưa chạy test/DB vì Docker daemon không kết nối. Chỉ xác minh/đóng Task 2 sau khi TV1 thay GET closure + thêm POST `/orders-lookup` (`orders.lookup.verify`, `throttle:orders-lookup`) và TV2 xác nhận Enum status; chưa chuyển Task 3. Chi tiết phase 05 và route contract member 1. | TV3 |
| Đổi trả, hoàn tiền và đánh giá | Cần đối chiếu hiện trạng | — | — | — |
| Admin đơn hàng, đổi trả và người dùng | Cần đối chiếu hiện trạng | — | — | — |
| Chatbot form nhu cầu + Gemini API | Cần đối chiếu hiện trạng | UI form mới; provider server-side; test bằng Http::fake | — | — |
| Unit/API/Feature tests, RBAC, EXPLAIN và kiểm tra bàn giao | Cần đối chiếu hiện trạng | — | — | — |


## Bổ sung cho báo cáo cuối kỳ (09/12/2026)

Đối chiếu hướng dẫn CI/CD, Unit Test, API Test và RBAC trên LMS. TV1 phụ trách workflow CI/CD/deploy-readiness; mỗi TV viết và ghi bằng chứng tests cho module riêng. Chatbot của TV3 được cập nhật từ rule-based/free text sang form nhu cầu + Gemini server-side; chưa đánh dấu xong cho đến khi có kiểm chứng API/Widget và fallback.
