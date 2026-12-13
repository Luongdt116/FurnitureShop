# Frontend system design

## Trạng thái bàn giao

Nhóm xác nhận Frontend đã hoàn tất và chuyển giao cho Backend ngày 2026-12-02. Backend dùng UI hiện tại làm hợp đồng đóng băng: tích hợp theo View/route/data contract đang có, không tự thiết kế lại. Tracker phase và các follow-up đã ghi nhận nằm tại `docs/03-frontend/progress-frontend.md`; các báo cáo cũ về việc chưa chạy E2E được giữ như trạng thái kiểm chứng tại thời điểm báo cáo, không phủ nhận việc nhóm đã bàn giao FE.

## Kiến trúc FE trong Laravel MVC

Frontend là Blade trong ứng dụng MVC, không phải SPA:

1. Browser gửi GET/POST/PATCH/DELETE tới named route trong `routes/web.php`.
2. Middleware xử lý session, auth, trạng thái user và quyền admin.
3. Với thao tác ghi, FormRequest validate input và Policy/ownership check quyền.
4. Controller lấy dữ liệu qua Model/Service; nghiệp vụ, transaction, giá, stock và status ở backend.
5. Controller trả Blade View/redirect + flash/errors hoặc JSON cho webhook.
6. Blade layout ghép partial/component và render biến Controller truyền vào. JavaScript chỉ điều khiển tương tác hiển thị/request; không quyết định nghiệp vụ.

```text
Browser → Route → Middleware → FormRequest/Policy → Controller → Service/Model → Blade/JSON
```

## Shell, tokens và component dùng chung

- Layout: `resources/views/layouts/storefront.blade.php`, `resources/views/layouts/admin.blade.php`.
- Partials: `resources/views/layouts/partials/storefront-header.blade.php`, `storefront-footer.blade.php`, `admin-sidebar.blade.php`, `admin-topbar.blade.php`, `cart-drawer.blade.php`, `role-banner.blade.php`.
- Components: `resources/views/components/` — button, badge, form, modal, toast, flash, pagination, product-card, chatbot.
- CSS entry/import order: `resources/css/app.css`; tokens ở `tokens.css`; base/storefront/admin/chatbot ở các stylesheet cùng thư mục.
- Browser entry: `resources/js/app.js`, module scripts ở `resources/js/modules/`, chatbot ở `resources/js/chatbot/`.
- Giữ theme walnut/champagne, font và hiệu ứng hiện có; giữ route names, ID/class được ghi trong route contract.

## Phase và hợp đồng dữ liệu

| Phase | View/file chính | Backend cấp dữ liệu qua | Quy tắc MVC |
| --- | --- | --- | --- |
| 01 Setup/shared | `resources/views/layouts/{storefront,admin}.blade.php`, `resources/views/layouts/partials/*`, `resources/views/components/*`, `resources/css/*` | Controller của trang hiện tại | Layout/component chỉ nhận dữ liệu; không query trong Blade. |
| 02 Storefront | `resources/views/storefront/{home,catalog,product-detail,page}.blade.php`, `resources/views/components/product-card.blade.php` | `app/Http/Controllers/StorefrontController.php`, Models `Product`, `Category`, `ProductImage` | GET/filter/search → controller query/eager-load/paginate → Blade; suggestions trả JSON do controller tạo. |
| 03 Cart/Checkout/Account | `resources/views/storefront/{cart,checkout,account}.blade.php`, `resources/views/storefront/auth/*.blade.php`, `resources/views/layouts/partials/cart-drawer.blade.php` | Controllers `CartController`, `CheckoutController`, `AccountController`, `PasswordResetController` | Form → route → validation/ownership → service/model → redirect/flash; server là nguồn giá và trạng thái. |
| 04 Orders/Returns/Reviews | `resources/views/storefront/orders/{index,show}.blade.php`, `resources/views/storefront/returns/{index,show}.blade.php`; review form nằm trong `orders/show` và `product-detail` | Controllers `OrderController`, `OrderCancellationController`, `ReturnRequestController`, `ReviewController` | Controller cấp quyền hành động/quantities; FormRequest/Policy/Service xử lý ghi; Blade chỉ render trạng thái. |
| 05 Admin | `resources/views/admin/dashboard.blade.php`, `admin/reports/revenue.blade.php`, `admin/orders/index.blade.php`, `admin/orders/show.blade.php`, `admin/users/index.blade.php`, `admin/placeholder.blade.php` | `app/Http/Controllers/Admin/DashboardController.php`, `ReportController.php`, `OrderController.php`, `UserController.php`; catalog controllers khi hoàn thiện | Middleware admin → validate/authorize → controller/service → Blade; admin không sửa stock trực tiếp. |
| 06 Chatbot | `resources/views/components/chatbot.blade.php`, `resources/js/chatbot/**/*`, `resources/css/chatbot.css` | `ChatController`, `ChatbotService`, `GeminiClient` trả webhook JSON | Delta mới: form nhu cầu trong widget; backend/Gemini đề xuất candidate IDs, server dựng product cards/links từ DB. Giữ shell/theme/Shadow DOM, không redesign phần khác. |
| 07 Acceptance | Browser flows qua các View ở trên | Route/controller thật của từng phase | Kiểm tra response và tương tác thực tế; ghi ngày, route, vai trò và bằng chứng vào tracker. |

## Các URL/contract FE cần giữ ổn định

- Storefront: `/`, `/catalog`, `/catalog/search`, `/catalog/suggestions`, `/product/{slug}`.
- Cart/checkout/account: `/cart`, `/checkout`, `/account/profile`, `/account/addresses`.
- Orders: `/orders`, `/orders/{order}`, `/orders/{order}/returns`, protected evidence `GET /orders/{order}/returns/{returnRequest}/evidence`, guest lookup `GET|POST /orders-lookup`.
- Admin: `/admin/*`; phân quyền từ middleware/database, không role-switch phía client.
- Chat webhook: `POST /chat/webhook`; request có `sessionId`, `message` tùy chọn, `context.url` same-origin và `preferences` (room_type, product_type, budget_min/max, material, color, style, dimensions, notes). Response giữ `response`, `products[]` và `suggestedQuestions[]`; URL thẻ do backend tạo từ DB và phải cùng origin. Widget form là thay đổi mới, được phép trong shell chatbot để khớp yêu cầu báo cáo cuối kỳ.
- Form mutation dùng Laravel route, `@csrf`, server validation và PRG; lỗi trả lại input an toàn, không giữ mật khẩu.

Guest lookup form fields: `order_code` + `contact` (phone or email). It must use the same endpoint for GET form/result and POST verification, apply the `orders-lookup` limiter, show no order data before successful verification, and after success only show masked phone/address and non-payment order details for the exact order held in a short-lived server session.

## Cách cập nhật thiết kế trong khi làm Backend

Không thay thiết kế FE khi backend hoàn thành một task. Nếu task làm thay đổi route, field, status, validation hoặc action khả dụng, cập nhật phần contract bị ảnh hưởng tại đây và route contract tương ứng; ghi ngày/lý do trong `docs/01-system-design/CHANGELOG.md`. Giữ UI Freeze và ghi việc cần FE xác nhận thay vì âm thầm đổi giao diện.

Chi tiết file/luồng MVC theo từng phase nằm trong `docs/03-frontend/phase-*/README.md`.


## Tuan6 là chuẩn giao diện

Tuan6 là mẫu high-fidelity ngoài repository. Chỉ mở `index.html`, `admin.html` và CSS trong thư mục Tuan6 nếu bản sao đó có trên máy thành viên. Tài liệu FE và Blade/CSS/JS đã commit trong repository là nguồn chuẩn dùng chung, nên không phụ thuộc đường dẫn máy của TV3. Duy trì thuần MVC: route -> controller -> Blade; không dùng trang HTML mẫu như SPA. Bảo toàn section order, lưới, khoảng cách, font, màu và tương tác; chỉ tối ưu tài nguyên tải bằng entrypoint theo layout/trang và lazy loading ảnh ngoài màn hình.


## Field contract checkout, đổi trả và đánh giá

- Checkout: `idempotency_key`, `recipient_name`, `phone`, `province`, `district`, `ward`, `address_line`, `note`, `payment_method`; Chỉ chấp nhận `cod` và `online_demo` trong hợp đồng hiện tại. Dữ liệu tài khoản có thể điền sẵn; không yêu cầu `address_id` nếu không bổ sung điều khiển tương ứng và được nhóm thống nhất.
- Đổi trả: một ảnh tùy chọn `evidence` (JPEG/PNG/WebP), giới hạn server 4 MB. Bố cục không đổi khi chỉnh hợp đồng field.
- Đánh giá: `comment` tối đa 1.000 ký tự cả ở giao diện và backend.


## Chatbot Gemini form contract (delta 2026-12-09)

Chat widget cần một form gọn để nhập nhu cầu sản phẩm; tối thiểu có loại phòng/loại sản phẩm và khoảng ngân sách, thêm các tiêu chí tùy chọn chất liệu/màu/phong cách/kích thước/ghi chú. Tôn trọng layout, màu, font, hiệu ứng và responsive của widget hiện tại. Server gọi Gemini Interactions API khi đã cấu hình; nếu chưa có key thì fallback bằng truy vấn catalog thật, không giả vờ đã kết nối AI. Browser không nhận API key. Giá/tồn kho/ảnh/URL trong cards luôn được server dựng lại từ product DB. Widget chỉ tạo DOM node và dùng `textContent`, chỉ nhận URL cùng origin; message/cards/suggested questions được lưu cùng nhau trong localStorage để khôi phục sau khi tải lại trang. Chi tiết payload và response nằm trong `docs/features/team-integration/route-contracts/route-contract-member-1.md`.
