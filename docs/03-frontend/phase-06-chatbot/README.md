# Frontend phase 06 — Chatbot

## Mục tiêu và công việc

Giữ Web Component/Shadow DOM, product cards, suggested questions, loading/error và khôi phục lịch sử. Delta mới theo yêu cầu cuối kỳ: thêm form Tư vấn sản phẩm trong widget gồm loại phòng/sản phẩm, ngân sách min/max, chất liệu, màu, phong cách, kích thước và ghi chú tùy chọn; gửi cùng `sessionId`/context đến Laravel webhook. Sau khi nhận câu trả lời, render tối đa 5 product cards và nút “Xem chi tiết” cùng origin. Chỉ dùng DOM API + `textContent`; không dùng `innerHTML`.

Giữ nguyên shell, theme, font, hiệu ứng và responsive hiện có của chatbot. Đây là thay đổi riêng bên trong chat panel, không mở lại thiết kế storefront/admin.

## File hiện có / điểm cần cập nhật

- Blade component: `resources/views/components/chatbot.blade.php`.
- Widget: `resources/js/chatbot/index.ts`, `components/base-component.ts`, `chat-launcher.ts`, `chat-widget.ts`, `chat-window.ts`.
- Services/types: `resources/js/chatbot/services/webhook.ts`, `storage.ts`.
- CSS: `resources/css/chatbot.css`; shell styles import qua `resources/css/app.css`.
- Backend contract: `POST /chat/webhook`, `ChatController`, `ChatbotService`, `GeminiClient`; cập nhật `docs/features/team-integration/route-contracts/route-contract-member-1.md`.

## Luồng MVC thuần

Widget gửi payload có `preferences` tới route Laravel. `ChatController` xử lý CSRF/session ownership/limiter/validation; `ChatbotService` truy vấn candidates active từ DB rồi gọi `GeminiClient` server-side. Server chỉ chấp nhận candidate IDs đã truy vấn và tự dựng fields/link cards từ DB. Widget chỉ render JSON an toàn trong Shadow DOM; không nhận Gemini key hoặc quyết định giá/tồn kho.

## Trạng thái hiện tại

Widget cũ đã có free-text, cards và history; chưa có form nhu cầu, chưa gọi Gemini. Phần form + Gemini là follow-up mới và chỉ đóng khi có FE validation, route/API tests, Gemini mock tests và link chi tiết hoạt động. Đọc contract tại `docs/01-system-design/frontend/README.md` và route contract dùng chung.
