# Backend phase 07 — Chatbot Gemini

TV3 phụ trách webhook tư vấn sản phẩm bằng Gemini và form nhu cầu trong khung chat. Khi chưa có `GEMINI_API_KEY`, chatbot dùng truy vấn sản phẩm thật trong database và câu trả lời fallback; không hiển thị hay tuyên bố đang dùng AI.

## Contract form → webhook

Widget giữ shell/Shadow DOM hiện tại và bổ sung form gồm `room_type`, `product_type`, `budget_min`, `budget_max`, `material`, `color`, `style`, `dimensions`, `notes`; người dùng có thể tiếp tục gửi `message` để tinh chỉnh hoặc chỉ gửi tiêu chí. Backend validate kiểu/độ dài, kiểm `budget_min <= budget_max`, cùng `sessionId` UUID và same-origin context. Không nhận PII/order details.

`ChatbotService` phải truy vấn và giới hạn product candidates active trong DB trước khi gọi Gemini. Gemini chỉ trả nội dung trả lời, candidate IDs và suggested questions. Server lọc ID theo candidate set và tự dựng name/image/price/stock/`product.detail` URLs từ DB. Kết quả trả `response`, `products[]` (tối đa 5), `suggestedQuestions[]`. Không tin URL, giá, tồn kho do model sinh.

Gọi Gemini Interactions API bằng Laravel HTTP Client qua `GeminiClient`; `GEMINI_API_KEY` và `GEMINI_MODEL` chỉ nằm trong config/environment/Secret Manager. Thêm timeout, retry giới hạn cho lỗi kết nối/5xx, fallback khi thiếu cấu hình/429/5xx/timeout/JSON sai; chặn prompt injection và câu hỏi ngoài phạm vi FurnitureShop. Không gửi lịch sử chat, dữ liệu cá nhân hay lịch sử đơn tới provider; email/số điện thoại trong tin hiện tại được che trước khi gọi.

## Chuẩn bị API key, model và quota

1. TV3/nhóm tạo hoặc chọn một Google Cloud project do nhóm quản lý, mở Google AI Studio → API keys, tạo key và xác nhận Gemini API/model được phép dùng. Kiểm tra usage, rate limit/quota và billing của project; hạn mức phụ thuộc project, model và tier nên không hard-code con số vào ứng dụng. Không dán key vào chat, issue, tài liệu, screenshot, Git hay mã nguồn. Mỗi thành viên dùng secret local riêng nếu cần; production dùng Secret Manager.
2. Khai báo local trong `.env` (file này phải được Git ignore): `GEMINI_API_KEY=...`, `GEMINI_MODEL=<model khả dụng đã chọn>`, `GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta`, cùng các giới hạn `GEMINI_TIMEOUT_SECONDS`, `GEMINI_MAX_OUTPUT_TOKENS` nếu được cấu hình. `.env.example` chỉ ghi tên biến và giá trị trống/placeholder, tuyệt đối không ghi key thật. Đưa biến cần thiết vào app service của Docker Compose. Laravel chỉ đọc chúng qua `config/services.php`; sau khi đổi config trên production phải refresh config cache theo quy trình deploy.
3. `GeminiClient` gửi `POST {GEMINI_BASE_URL}/interactions`, JSON body, `Content-Type: application/json` và header `x-goog-api-key`. Request dùng `system_instruction`, JSON `response_format`, `store: false` và giới hạn output token. Đây là API key server-to-server, không phải Bearer token đăng nhập của khách. Khách chỉ gửi form tới webhook Laravel bằng session/CSRF token của ứng dụng; browser không gọi Gemini trực tiếp.
4. Token trong Gemini nghĩa là đơn vị đo lượng input/output được dùng và có thể tính quota/chi phí; đó không phải token xác thực. Giới hạn candidate sản phẩm, nội dung đầu vào và `max_output_tokens`; áp dụng limiter để kiểm soát spam/quota. Xử lý riêng thiếu key/cấu hình, 401/403/404 (key, quyền hoặc model), 429 (quota), timeout/5xx và response sai schema bằng fallback an toàn. Chỉ retry lỗi kết nối/5xx tối đa một lần; không retry validation/auth/quota. Ghi status, latency và token usage metadata nếu có; không ghi API key, prompt/chat thô hay PII.

Unit tests dùng `Http::fake()` cho parsing, ID ngoài candidate set, timeout, 429 và lỗi JSON; API/Feature tests xác minh CSRF, limiter, form validation, response contract, product URLs và khôi phục history. Không gọi API Gemini thật trong CI.

## Task implementation records

Sau mỗi task, ghi ngày, file thực sự thay đổi, MVC flow, contract, kết quả test và việc còn lại theo `../PHASE_UPDATE_TEMPLATE.md`.

Tài liệu Google chính thức: [Gemini API Getting Started](https://ai.google.dev/gemini-api/docs/get-started), [API reference](https://ai.google.dev/api), [API keys](https://ai.google.dev/gemini-api/docs/api-key), [rate limits](https://ai.google.dev/gemini-api/docs/rate-limits).

## 2026-12-13 — TV3 TASK 5: triển khai chatbot và webhook sản phẩm — Đạt theo xác nhận người dùng

- Tạo `app/Services/GeminiClient.php`; cập nhật `config/services.php`, `.env.example`, `ChatbotService`, `ChatController`. Luồng MVC: POST route có sẵn → validate message/session/preferences/same-origin → transaction ngắn để lưu user message và đọc context → truy vấn active products + category/image eager-load → Gemini Interactions API (nếu có key) → whitelist product IDs → dựng card fields và `product.detail` URL từ DB → lưu assistant message cùng `chat_messages.metadata` → JSON webhook.
- Widget trong Shadow DOM cập nhật `WebhookRequest`/`WebhookResponse`, form tiêu chí sản phẩm, parse contract an toàn, render nội dung bằng DOM API/`textContent`, chỉ nhận URL cùng origin; `StorageService` đã lưu message, product cards và suggested questions trong localStorage. Không thêm migration vì `chat_messages.metadata` đã có; không sửa `routes/web.php` vì route webhook hiện hữu đã khớp contract.
- Config local: `GEMINI_API_KEY`, `GEMINI_MODEL`, `GEMINI_BASE_URL`, timeout và output limit. Ở lần kiểm tra code ban đầu chưa xác minh được provider do chưa có cấu hình nhìn thấy trong môi trường làm việc; chatbot vẫn có fallback truy vấn catalog database. Người dùng hiện đã xác nhận luồng chatbot hoạt động; không ghi API key vào tài liệu.
- PHP syntax check cho `ChatController`, `ChatbotService`, `GeminiClient`, `config/services.php`: PASS; `git diff --check`: PASS; `npm run build`: PASS (Vite, 74 modules). Không chạy unit/API/feature tests. Pint chưa xác minh được vì command báo không ghi được file; Docker daemon hiện không chạy nên chưa kiểm tra trong PHP 8.3 container/E2E. Cần chạy CI/test suite + Pint; sau khi thêm API key local, recreate app container rồi kiểm tra 1 request thật/usage trên AI Studio.
- Schema/route contract không đổi; response giữ `response`, `products[]` và `suggestedQuestions[]` tùy chọn. API provider theo Interactions API: `POST /v1beta/interactions`.
- Rà soát tương tác theo ảnh người dùng: sửa phân loại follow-up để tin nhắn ngắn như “khoảng 30 triệu”, chọn loại phòng, chất liệu hoặc màu được nối với câu hỏi tư vấn trước đó; nhận diện “tìm bàn ăn” như yêu cầu tìm sản phẩm. Thêm `tests/Unit/Services/ChatbotConversationContextUnitTest.php` cho luồng ngân sách/chất liệu và câu hỏi ngoài phạm vi.
- Người dùng xác nhận chatbot đã hoạt động sau khi sửa luồng follow-up. `php -l` trên service và file unit test PASS; `git diff --check` PASS. PHPUnit tự động chưa chạy: host dùng PHP 8.2.12 trong khi project cần PHP 8.3+; lệnh qua Docker bị từ chối kết nối Docker Desktop engine (npipe). Phần kiểm thử tự động còn lại chuyển sang TV3 TASK 6, không dùng việc này để phủ nhận kiểm tra UI thủ công của người dùng.
- Bước tiếp theo: TV3 TASK 6 tại phase 08 — viết/chạy Unit, API/Feature, RBAC và query-budget tests cho module TV3; dùng `Http::fake()` cho Gemini, không gọi provider thật. Xem `docs/04-testing/README.md`.
