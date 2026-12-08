# Tiến độ Frontend

Cập nhật: 2026-12-02  
Nguồn đối chiếu: `PROMPT_FE_FURNITURESHOP.docx`, các View hiện có trong `resources/views/`, route contract và `features/team-integration/progress/progress-member-3.md`.

Frontend đang được đồng bộ lại theo mẫu Tuan6 sau khi đối chiếu trực tiếp với code hiện có. Trạng thái phase bên dưới chỉ ghi nhận phần đã triển khai; không được xem là nghiệm thu giao diện cho đến khi từng trang được so khớp bố cục với `index.html`/`admin.html` trong thư mục mẫu. Các tối ưu tải chỉ được chấp nhận khi ảnh chụp trước/sau vẫn giữ nguyên bố cục và hiệu ứng mẫu.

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
| 06. Chatbot | Widget, form nhu cầu sản phẩm, Gemini, thẻ sản phẩm, lỗi và khôi phục lịch sử | **Widget cũ đã bàn giao; form mới là follow-up** | Thêm form trong widget theo route contract; giữ shell/theme/Shadow DOM. Gemini E2E sau BE; [file map và MVC](phase-06-chatbot/README.md). |
| 07. Nghiệm thu giao diện | Responsive, validation, empty/error/success, điều hướng và regression | **FE handoff hoàn tất; regression tích hợp còn lại** | Chạy browser toàn luồng sau BE và ghi bằng chứng; không tự ý mở lại thiết kế FE; [checklist MVC](phase-07-acceptance/README.md). |

## Điều kiện cho Backend bắt đầu

Backend có thể triển khai theo hợp đồng UI Freeze hiện tại. Khi tích hợp, đối chiếu từng endpoint/data contract với phase FE tương ứng; nếu cần đổi route, field hoặc trạng thái giao diện, cập nhật route contract và ghi rõ ảnh hưởng trước khi sửa.


## Chuẩn giao diện bắt buộc: Tuan6

Tuan6 là mẫu high-fidelity ngoài repo: đối chiếu `index.html`, `admin.html` và CSS trong bản sao nếu máy thành viên có. Để làm việc trên các máy riêng, nguồn chuẩn dùng chung là các quyết định đã ghi tại `docs/01-system-design/frontend/README.md` cùng View/CSS/JS đã commit trong repo; không yêu cầu mọi người phải có đường dẫn ổ đĩa của TV3. Blade giữ section order, lưới, chiều rộng, khoảng cách, màu nền/nút, font, hiệu ứng và responsive; chỉ thay dữ liệu tĩnh bằng dữ liệu Laravel. Dùng class/id hiện có; các link đi qua route MVC, không chuyển ứng dụng thành SPA.

Tối ưu tải mà không đổi diện mạo: dùng entrypoint CSS/JS theo storefront/admin; chỉ nạp CSS thương mại ở trang cart/checkout/account/order/return; chỉ nạp module JS khi trang có phần tử tương ứng; ảnh dưới màn hình dùng `loading="lazy"`, ảnh hero dùng `fetchpriority="high"` và `decoding="async"`; không trì hoãn font/ảnh LCP theo cách làm thay đổi bố cục. Bootstrap và Font Awesome giữ cùng phiên bản giữa hai layout.


## Delta chatbot theo yêu cầu báo cáo cuối kỳ (2026-12-09)

Form nhập nhu cầu sản phẩm chưa có trong widget hiện tại. Đây là phạm vi bổ sung riêng cho chat panel; không mở lại layout storefront/admin. FE và BE cùng dùng request contract trong `docs/features/team-integration/route-contracts/route-contract-member-1.md`; form chỉ được đánh dấu hoàn tất sau khi kiểm tra responsive, validation, cards và link chi tiết.
