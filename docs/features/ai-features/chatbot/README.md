# Chatbot FurnitureShop

Hợp đồng hiện hành nằm ở mục Chatbot trong `../../../02-backend/phase-00-planning/PROMPT_BE_FURNITURESHOP_V3.docx` và `../../../02-backend/phase-07-chatbot/README.md`.

## Current state vs. target

Code hiện tại trong `resources/js/chatbot/` và `app/Services/ChatbotService.php` là widget có product cards và logic rule-based; chưa gọi Gemini và chưa có form nhu cầu sản phẩm. Đây là trạng thái hiện tại, không phải đích bàn giao.

Đích bàn giao là form tư vấn trong widget (phòng, loại sản phẩm, ngân sách, chất liệu, màu, phong cách, kích thước, ghi chú) gửi đến `POST /chat/webhook`. Laravel xác thực payload, tìm candidate products active từ DB, gọi Gemini server-side và chỉ nhận candidate IDs/response. Server dựng product cards và link `product.detail` từ dữ liệu DB; người dùng bấm “Xem chi tiết” để mở sản phẩm phù hợp. Chatbot chỉ tư vấn sản phẩm/chính sách FurnitureShop, không trả lời ngày giờ hay câu ngoài phạm vi.

API key chỉ ở server và Google Secret Manager khi deploy. Unit tests/API tests dùng `Http::fake()`, không gọi Gemini thật trong CI. Giữ response schema đồng bộ giữa route contract, `ChatController`, `ChatbotService` và TypeScript types; dùng `chat_messages.metadata` hiện có, không tạo migration trùng.
