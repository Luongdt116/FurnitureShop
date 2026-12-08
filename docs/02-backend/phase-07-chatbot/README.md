# Backend phase 07 — Chatbot Gemini

TV3 phụ trách webhook tư vấn sản phẩm bằng Gemini và form nhu cầu trong khung chat. Hiện trạng code là rule-based, chưa gọi AI; phần mới phải được triển khai và kiểm thử, không tuyên bố Gemini đang hoạt động trước khi có provider/config thật.

## Contract form → webhook

Widget giữ shell/Shadow DOM hiện tại và bổ sung form gồm `room_type`, `product_type`, `budget_min`, `budget_max`, `material`, `color`, `style`, `dimensions`, `notes`; người dùng có thể tiếp tục gửi `message` để tinh chỉnh. Backend validate kiểu/độ dài, kiểm `budget_min <= budget_max`, cùng `sessionId` UUID và same-origin context. Không nhận PII/order details.

`ChatbotService` phải truy vấn và giới hạn product candidates active trong DB trước khi gọi Gemini. Gemini chỉ trả nội dung trả lời, candidate IDs và suggested questions. Server lọc ID theo candidate set và tự dựng name/image/price/stock/`product.detail` URLs từ DB. Kết quả trả `response`, `products[]` (tối đa 5), `suggestedQuestions[]`. Không tin URL, giá, tồn kho do model sinh.

Gọi Gemini bằng Laravel HTTP Client qua `GeminiClient`; `GEMINI_API_KEY` và `GEMINI_MODEL` chỉ nằm trong config/environment/Secret Manager. Thêm timeout, retry giới hạn, fallback khi 429/5xx/timeout/JSON sai; chặn prompt injection và câu hỏi ngoài phạm vi FurnitureShop. Không gửi dữ liệu cá nhân hay lịch sử đơn.

## Chuẩn bị API key, model và quota

1. TV3/nhóm tạo hoặc chọn một Google Cloud project do nhóm quản lý, mở Google AI Studio → API keys, tạo key và xác nhận Gemini API/model được phép dùng. Kiểm tra usage, rate limit/quota và billing của project; hạn mức phụ thuộc project, model và tier nên không hard-code con số vào ứng dụng. Không dán key vào chat, issue, tài liệu, screenshot, Git hay mã nguồn. Mỗi thành viên dùng secret local riêng nếu cần; production dùng Secret Manager.
2. Khai báo local trong `.env` (file này phải được Git ignore): `GEMINI_API_KEY=...`, `GEMINI_MODEL=<model khả dụng đã chọn>`, `GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta`, cùng các giới hạn `GEMINI_TIMEOUT_SECONDS`, `GEMINI_MAX_OUTPUT_TOKENS` nếu được cấu hình. `.env.example` chỉ ghi tên biến và giá trị trống/placeholder, tuyệt đối không ghi key thật. Đưa biến cần thiết vào app service của Docker Compose. Laravel chỉ đọc chúng qua `config/services.php`; sau khi đổi config trên production phải refresh config cache theo quy trình deploy.
3. `GeminiClient` gửi `POST {GEMINI_BASE_URL}/models/{GEMINI_MODEL}:generateContent`, JSON body, `Content-Type: application/json` và header `x-goog-api-key`. Đây là API key server-to-server, không phải Bearer token đăng nhập của khách. Khách chỉ gửi form tới webhook Laravel bằng session/CSRF token của ứng dụng; browser không gọi Gemini trực tiếp.
4. Token trong Gemini nghĩa là đơn vị đo lượng input/output được dùng và có thể tính quota/chi phí; đó không phải token xác thực. Giới hạn số candidate sản phẩm, lịch sử gửi lên, kích thước input và `maxOutputTokens`; áp dụng limiter để kiểm soát spam/quota. Xử lý riêng thiếu key/cấu hình, 401/403/404 (key, quyền hoặc model), 429 (quota), timeout/5xx và response sai schema bằng fallback an toàn. Chỉ retry lỗi tạm thời một lần tối đa; không retry validation/auth/quota vô hạn. Ghi status, latency, mã lỗi và token usage metadata nếu có; không ghi API key, prompt/chat thô hay PII.

Unit tests dùng `Http::fake()` cho parsing, ID ngoài candidate set, timeout, 429 và lỗi JSON; API/Feature tests xác minh CSRF, limiter, form validation, response contract, product URLs và khôi phục history. Không gọi API Gemini thật trong CI.

## Task implementation records

Sau mỗi task, ghi ngày, file thực sự thay đổi, MVC flow, contract, kết quả test và việc còn lại theo `../PHASE_UPDATE_TEMPLATE.md`.

Tài liệu Google chính thức: [Gemini API Getting Started](https://ai.google.dev/gemini-api/docs/get-started), [API reference](https://ai.google.dev/api), [API keys](https://ai.google.dev/gemini-api/docs/api-key), [rate limits](https://ai.google.dev/gemini-api/docs/rate-limits).
