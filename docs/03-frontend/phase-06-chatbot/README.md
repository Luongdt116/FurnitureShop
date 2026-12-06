# Frontend phase 06 — Chatbot

## Mục tiêu và công việc

Giữ Web Component và Shadow DOM; gửi message tới Laravel webhook; render câu trả lời, 1–5 product cards, suggested questions, trạng thái loading/error và khôi phục nội dung/thẻ sau reload. Chỉ dùng DOM API + `textContent`; URL phải cùng origin; không dùng echo mock làm chatbot thật.

## File hiện có / điểm cần cập nhật

- Blade component: `resources/views/components/chatbot.blade.php`.
- Widget: `resources/js/chatbot/index.ts`, `components/base-component.ts`, `chat-launcher.ts`, `chat-widget.ts`, `chat-window.ts`.
- Services: `resources/js/chatbot/services/webhook.ts`, `storage.ts`.
- CSS: `resources/css/chatbot.css`; shell styles import qua `resources/css/app.css`.
- Backend: `app/Http/Controllers/ChatController.php`, `app/Services/ChatbotService.php`, Models `ChatConversation`, `ChatMessage`; `chat_messages.metadata` đã có migration.

## Luồng MVC thuần

Widget chỉ gửi request tới route Laravel. `ChatController` xác thực CSRF/ownership/limiter và gọi `ChatbotService`; service truy vấn `Product::active()` cùng ảnh/giá thật, tạo URL bằng named route và trả JSON; Controller lưu conversation/message/metadata bằng Models rồi trả response. Widget render JSON an toàn trong Shadow DOM và lưu cache lịch sử; server/database là nguồn tin cậy, localStorage không được quyết định giá/tồn kho.

## Trạng thái hiện tại

Progress thành viên 3 ghi chatbot đã tích hợp cơ bản; UI và end-to-end vẫn cần kiểm tra. Xác nhận payload FE–BE, product cards sau reload và link chi tiết trước khi đóng phase.


## Chuẩn giao diện bắt buộc: Tuan6

Nguồn chuẩn duy nhất là `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2` (`index.html`, `admin.html`, `css/base.css`, `css/storefront.css`, `css/admin.css`, `css/chatbot.css`). Blade phải giữ đúng thứ tự section, hệ lưới, chiều rộng, khoảng cách, màu nền/nút, font, hiệu ứng và responsive của mẫu; chỉ thay dữ liệu tĩnh bằng dữ liệu Laravel. Dùng đúng class/id hiện có trong mẫu, không tự tạo bộ giao diện thay thế. Các link có thể điều hướng qua route MVC riêng, không chuyển ứng dụng thành SPA.

Tối ưu tải mà không đổi diện mạo: dùng entrypoint CSS/JS theo storefront/admin; chỉ nạp CSS thương mại ở trang cart/checkout/account/order/return; chỉ nạp module JS khi trang có phần tử tương ứng; ảnh dưới màn hình dùng `loading="lazy"`, ảnh hero dùng `fetchpriority="high"` và `decoding="async"`; không trì hoãn font/ảnh LCP theo cách làm thay đổi bố cục. Bootstrap và Font Awesome giữ cùng phiên bản giữa hai layout.
