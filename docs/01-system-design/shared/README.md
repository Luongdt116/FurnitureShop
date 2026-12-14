# Thiết kế dùng chung

## Nguồn sự thật

- Database/schema: `database/migrations/` và các Model hiện có; không dựng lại schema bằng SQL.
- UI/route contract: `docs/01-system-design/frontend/README.md` và `docs/features/team-integration/route-contracts/`.
- Backend boundaries/MVC: `docs/01-system-design/backend/README.md`.
- Trạng thái từng mục: `docs/features/team-integration/progress/progress-backend.md` và `docs/03-frontend/progress-frontend.md`.

## Cách ghi nhận thay đổi xuyên nhóm

Khi task thay đổi route, enum, service signature, database field, status, file upload, auth/ownership hoặc webhook:

1. Cập nhật tài liệu chuyên môn ở `backend/` hoặc `frontend/`.
2. Cập nhật route/service/schema contract liên quan trong route contracts hoặc tài liệu backend.
3. Ghi entry có ngày trong `../CHANGELOG.md`, nêu task/member, quyết định, file thực sự sửa/tạo, consumer bị ảnh hưởng, kiểm tra và việc còn mở.
4. Cập nhật progress tracker tương ứng; nếu không đổi hợp đồng, ghi rõ điều đó.

Không xóa entry cũ; thêm entry mới để người tiếp tục có thể hiểu trạng thái và lý do thay đổi.


## Hợp đồng FE–BE đã chốt cho prompt V3

- Checkout hiện gửi `idempotency_key`, `recipient_name`, `phone`, `province`, `district`, `ward`, `address_line`, `note` và `payment_method` (`cod` hoặc `online_demo`; từ chối phương thức không có trong form FE hiện tại). Backend xác thực đăng nhập, tính lại giá/tồn kho ở server, và lưu snapshot địa chỉ từ các trường này; không bắt buộc `address_id` vì form hiện tại không gửi trường đó. Địa chỉ đã lưu có thể dùng để điền sẵn mà không đổi bố cục.
- Form đổi trả gửi một file tùy chọn `evidence` (JPEG/PNG/WebP tối đa 4 MB), lưu ảnh mới vào private local disk trong `return_requests.evidence_image`. `GET /orders/{order}/returns/{returnRequest}/evidence` (`orders.returns.evidence`) chỉ cho chủ đơn hoặc admin xem qua `auth/active`; endpoint có kiểm soát tiếp tục đọc được path legacy. Không đổi schema.
- Nhận xét đánh giá giới hạn 1.000 ký tự ở cả `maxlength` phía Blade và validation server.
- Kiểm thử chạy bằng MySQL trên `furniture_test`; `Tests\TestCase` dừng trước khi boot/migrate nếu connection không phải MySQL hoặc tên DB không kết thúc `_test`.


## RBAC dùng chung

Schema hiện có các role `customer`/`admin`; guest là trạng thái chưa đăng nhập, không phải DB role. Không tự thêm role hoặc package RBAC khi chưa có quyết định. Guest được xem catalog/giỏ guest/chatbot giới hạn và tra cứu đơn sau xác minh; customer chỉ truy cập dữ liệu sở hữu; admin phải có role admin và active. Route dùng middleware, bản ghi dùng Policy/Gate/ownership query; test cả allow/deny và IDOR qua URL/API.

Guest order lookup contract: `GET /orders-lookup` renders the form/result, `POST /orders-lookup` accepts `order_code` + `contact` (phone or email) and uses the named `orders-lookup` limiter keyed by IP and normalized order code. Wrong code/contact share one message. Success stores only the exact order ID in the server session for 10 minutes; guest output masks phone/address and omits payment details. GET/POST are integrated to `OrderLookupController` on branch `Duc_Luong` and named `orders.lookup` / `orders.lookup.verify`.

## Gemini chatbot contract

Widget gửi `sessionId`, `context.url` same-origin, message tùy chọn và `preferences` từ form nhu cầu: room_type, product_type, budget_min/max, material, color, style, dimensions, notes. Backend lọc candidate products active từ DB rồi gọi Gemini server-side. Model chỉ trả response, candidate product IDs và suggested questions; backend validate candidate IDs và dựng card fields/URLs lại từ DB. API key không vào client hoặc logs. Chi tiết tại route contract và `docs/02-backend/phase-07-chatbot/README.md`.

Cấu hình vận hành: key lấy từ Google AI Studio API keys và đặt trong `.env` local hoặc Secret Manager production; model/base URL là cấu hình, không hard-code. Laravel gọi Gemini Interactions API `POST /v1beta/interactions` với header `x-goog-api-key`; key không phải token đăng nhập và tuyệt đối không gửi tới browser. Webhook của khách vẫn dùng CSRF/session của Laravel. Kiểm tra quota/rate limit/billing theo project, giới hạn context/output tokens, xử lý 401/403/404/429/timeout/5xx và fallback. Không gửi lịch sử chat hoặc thông tin cá nhân tới provider; câu trả lời fallback lấy product thật từ catalog database.

## Quy trình cuối kỳ

Mỗi thành viên nộp issue/branch/commit/PR, Unit/API/Feature test output, CI run và ghi phần còn thiếu. TV1 giữ CI/CD và deploy readiness; production target/rollout ghi tại `docs/05-deployment/README.md`.
