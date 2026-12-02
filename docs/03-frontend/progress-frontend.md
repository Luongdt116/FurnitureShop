# Tiến độ Frontend

Cập nhật: 2026-12-02  
Nguồn đối chiếu: `PROMPT_FE_FURNITURESHOP.docx`, các View hiện có trong `resources/views/`, route contract và `features/team-integration/progress/progress-member-3.md`.

Theo xác nhận của nhóm ngày 2026-12-02, FE đã hoàn thành và bàn giao cho BE. Các trạng thái “chờ xác minh/chưa hoàn thành” bên dưới là các ghi nhận từ lần đối chiếu code trước đó; hãy kiểm tra branch FE mới nhất trước khi coi chúng là blocker hoặc yêu cầu làm lại.

## Quy ước trạng thái

- **Hoàn thành bàn giao**: artifact/contract của phase đã có; chưa tự động đồng nghĩa kiểm thử trình duyệt đã nghiệm thu.
- **Đã triển khai, chờ xác minh**: View hoặc tính năng đã có theo code/báo cáo hiện tại, còn cần chạy trên branch đang tích hợp và kiểm tra tương tác.
- **Chưa hoàn thành**: còn hạng mục chức năng đã xác định chưa có.
- Mỗi khi cập nhật phase, ghi các file **thực sự sửa/tạo** riêng với file chỉ được đọc/đối chiếu; lấy danh sách từ diff của phần việc đó. Ghi ngày, người xác nhận và bằng chứng (View, ảnh/chạy trình duyệt, test hoặc route contract). Không đánh dấu toàn bộ FE hoàn tất chỉ vì prompt hoặc View đã tồn tại.

## Các phase

| Phase | Phạm vi | Trạng thái hiện tại | Bằng chứng / việc còn lại |
| --- | --- | --- | --- |
| 01. Setup và giao diện dùng chung | Theme, layout storefront/admin, tokens, components, class/ID và route handoff | **Hoàn thành bàn giao** | Prompt FE, route contract và layouts/components đã bàn giao; browser regression sau tích hợp là follow-up; [file map và MVC](phase-01-setup/README.md). |
| 02. Storefront | Trang chủ, catalog, tìm kiếm, chi tiết sản phẩm và trang thông tin | **Hoàn thành bàn giao theo xác nhận nhóm** | View hiện có; payload/error state được đối chiếu khi BE tích hợp; [file map và MVC](phase-02-storefront/README.md). |
| 03. Cart, Checkout và Account | Drawer/cart, checkout/payment, auth, hồ sơ và địa chỉ | **Hoàn thành bàn giao theo xác nhận nhóm** | Validation/route mismatch nếu có sẽ ghi thành integration follow-up; [file map và MVC](phase-03-cart-checkout-account/README.md). |
| 04. Orders, Returns và Reviews | Danh sách/chi tiết đơn, tracking/hủy, đổi trả, đánh giá | **Hoàn thành bàn giao theo xác nhận nhóm** | E2E mới là follow-up tích hợp; [file map và MVC](phase-04-orders-returns-reviews/README.md). |
| 05. Admin | Dashboard, Catalog, orders, returns và users | **Hoàn thành bàn giao theo xác nhận nhóm; cần reconcile branch** | Lần đọc checkout trước thấy placeholder Admin Catalog và thiếu list View Returns; kiểm tra branch FE mới nhất trước khi mở lại task; [file map và MVC](phase-05-admin/README.md). |
| 06. Chatbot | Widget, thẻ sản phẩm, trạng thái lỗi và khôi phục lịch sử | **Hoàn thành cơ bản theo xác nhận nhóm** | E2E sau khi BE tích hợp là follow-up; [file map và MVC](phase-06-chatbot/README.md). |
| 07. Nghiệm thu giao diện | Responsive, validation, empty/error/success, điều hướng và regression | **FE handoff hoàn tất; regression tích hợp còn lại** | Chạy browser toàn luồng sau BE và ghi bằng chứng; không tự ý mở lại thiết kế FE; [checklist MVC](phase-07-acceptance/README.md). |

## Điều kiện cho Backend bắt đầu

Backend có thể triển khai theo hợp đồng UI Freeze hiện tại. Khi tích hợp, đối chiếu từng endpoint/data contract với phase FE tương ứng; nếu cần đổi route, field hoặc trạng thái giao diện, cập nhật route contract và ghi rõ ảnh hưởng trước khi sửa.
