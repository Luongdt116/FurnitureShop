# Chatbot FurnitureShop

Hợp đồng triển khai đầy đủ hiện nằm ở mục Chatbot trong `../../../02-backend/phase-00-planning/PROMPT_BE_FURNITURESHOP_V2.docx`. Tài liệu này là điểm vào cho các thiết kế riêng sau này về webhook, product cards, Shadow DOM và khôi phục lịch sử.

Widget được tích hợp trong `resources/js/chatbot/`; backend nằm ở `app/Http/Controllers/ChatController.php` và `app/Services/ChatbotService.php`. Trước khi đổi response, đối chiếu kiểu dữ liệu ở widget, route `chat.webhook` và `chat_messages.metadata`.
