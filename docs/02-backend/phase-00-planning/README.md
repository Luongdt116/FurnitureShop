# Backend planning

Prompt Backend hiện hành là [`PROMPT_BE_FURNITURESHOP_V3.docx`](PROMPT_BE_FURNITURESHOP_V3.docx). V3 là nguồn giao việc duy nhất; bản V2 đã được xóa. Mỗi thành viên làm trên máy riêng cần checkout cùng repo, mở prompt V3 từ đường dẫn tương đối trong repo và chỉ làm đúng phần thành viên của mình. Không phụ thuộc ổ đĩa, đường dẫn Windows cá nhân, hoặc tệp mẫu chưa commit.

## Tài liệu phải đọc theo thành viên

Mọi thành viên đọc trước:

- `docs/01-system-design/shared/README.md` — schema, ownership và hợp đồng tích hợp đã chốt.
- `docs/01-system-design/backend/README.md` — luồng MVC và ranh giới Controller/Service/Model.
- `docs/01-system-design/frontend/README.md` — routes, View, field và quy tắc UI Freeze.
- `docs/03-frontend/progress-frontend.md` — tiến độ/handoff FE và các follow-up.
- `docs/features/team-integration/route-contracts/README.md` — quy tắc khai báo route; kiểm tra thêm hợp đồng theo thành viên bên dưới.
- `docs/02-backend/README.md` và `docs/features/team-integration/progress/progress-backend.md` — phase/task mapping và trạng thái việc đã bàn giao.
- `docs/04-testing/README.md` và `docs/05-deployment/README.md` — unit/API/feature test, CI/CD và kế hoạch Google Cloud.
- Các tài liệu trên LMS: “Hướng dẫn triển khai CI/CD”, “Hướng dẫn kiểm thử Unit test”, “Hướng dẫn kiểm thử API”, “Hướng dẫn thiết kế phân quyền RBAC”; ghi lại phần đã áp dụng trong phase record.
- `database/migrations/`, Models, Controllers, Services và Blade hiện có — nguồn sự thật của schema/code. Không dùng SQL cũ để dựng lại DB.

### TV1 — nền tảng, storefront, báo cáo, admin catalog

Đọc prompt V3 phần TV1, cộng thêm:

- `docs/02-backend/phase-01-foundation/README.md`
- `docs/02-backend/phase-03-catalog-inventory/README.md`
- `docs/02-backend/phase-06-admin/README.md`
- `docs/02-backend/phase-08-verification/README.md`
- `docs/04-testing/README.md` và `docs/05-deployment/README.md`
- `docs/features/team-integration/route-contracts/route-contract-member-1.md` và `member-2-route-contract.md` để ghép route thống nhất, không khai báo trùng. TV1 là chủ sở hữu duy nhất của `routes/web.php`.

### TV2 — giỏ hàng, checkout, thanh toán, auth/account, stock

Đọc prompt V3 phần TV2, cộng thêm:

- `docs/02-backend/phase-01-foundation/README.md`
- `docs/02-backend/phase-02-auth-account/README.md`
- `docs/02-backend/phase-04-cart-checkout-payment/README.md`
- `docs/02-backend/phase-08-verification/README.md`
- `docs/04-testing/README.md`
- `docs/features/team-integration/route-contracts/member-2-route-contract.md` để gửi route contract cho TV1; TV2 không tự sửa `routes/web.php`.

### TV3 — orders, returns, reviews, chatbot, admin orders

Đọc prompt V3 phần TV3, cộng thêm:

- `docs/02-backend/phase-01-foundation/README.md`
- `docs/02-backend/phase-05-orders-returns-reviews/README.md`
- `docs/02-backend/phase-06-admin/README.md`
- `docs/02-backend/phase-07-chatbot/README.md`
- `docs/02-backend/phase-08-verification/README.md`
- `docs/04-testing/README.md`
- `docs/features/team-integration/route-contracts/route-contract-member-1.md` (hợp đồng orders/returns/admin/chat) và `member-2-route-contract.md` (hợp đồng checkout/các phụ thuộc TV2).

Tuan6 là nguồn tham khảo giao diện ngoài repo, không phải tài liệu bắt buộc để máy khác chạy. Dùng bản sao tại `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2` chỉ khi máy thành viên có thư mục đó. Khi không có, các tài liệu `docs/01-system-design/frontend/README.md`, `docs/03-frontend/progress-frontend.md` và View/CSS/JS hiện có trong repo là nguồn chuẩn; không được dựa vào đường dẫn máy của TV3.

## Điểm cần xử lý trước khi coi BE hoàn tất

- TV2: rà lại `OrderPlacementService` đang cộng/nhân tiền qua `float`; chuyển phép tính tiền sang biểu diễn decimal chính xác, giữ snapshot khớp schema và thêm kiểm chứng không sai lệch. Khóa sản phẩm theo ID tăng dần, kiểm tồn trong transaction và unique idempotency key hiện đã có; vẫn phải chạy kiểm thử đồng thời trên MySQL test DB.
- TV3: Task 1 khảo sát ngày 2026-12-10 xác nhận `return_requests.evidence_image` nullable đủ lưu một ảnh nên không cần migration/schema/index mới. `ReturnRequestController` hiện vẫn lưu ảnh đổi trả trên public disk; task triển khai đổi trả phải chuyển ảnh mới sang private storage và phục vụ qua route có Policy, đồng thời giữ cách đọc an toàn cho ảnh legacy. Xem record trong `phase-05-orders-returns-reviews/README.md`.
- Checkout hiện giới hạn payment method theo FE (`cod`, `online_demo`) và yêu cầu idempotency key UUID. Nếu muốn bật cổng mới hoặc đổi field, cập nhật FE contract trước.

## Task implementation records

Giữ scope/contract trong V3. Khi task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi file thực sự tạo/sửa, MVC flow, contract, bằng chứng và bước tiếp theo.

## 2026-12-09 — TV1 / TASK 1: Khảo sát dự án và đối chiếu index — Đạt

- File tạo mới: `database/migrations/2026_12_09_000001_add_missing_storefront_and_coupon_indexes.php`.
- File đã sửa: không sửa migration cũ, không sửa file nghiệp vụ TV2/TV3.
- Luồng MVC thực tế: đối chiếu `routes/web.php` → `bootstrap/app.php` / `AppServiceProvider` → `StorefrontController`, `Admin\DashboardController`, `Admin\ReportController` → `RevenueCalculationService` → Models & MySQL 8.0 (`furniture` + `furniture_test`).
- Route/schema/service contract thay đổi: bổ sung additive indexes chưa tồn tại cho phạm vi TV1 (`idx_categories_active_sort`, `idx_products_active_price`, `idx_products_active_discount`, `idx_products_name`, `idx_coupons_active_schedule`); không đổi route/service contract giữa các thành viên.
- Đã xác minh:
  - Tạo và cấp quyền DB riêng `furniture_test`, chạy đầy đủ 12 migrations trên cả `furniture` và `furniture_test`.
  - `EXPLAIN` trước/sau trên MySQL 8.0: `categories` active menu chuyển từ `ALL / Using filesort` sang `ref` (`idx_categories_active_sort`); tìm kiếm tiền tố `products.name LIKE 'Sofa%'` chuyển từ `ALL` sang `range` (`idx_products_name`); lọc `coupons` hiệu lực dùng `range` (`idx_coupons_active_schedule`). Ghi nhận bảng `orders` hiện quét theo phạm vi ngày (thuộc boundary TV2/TV3 nên TV1 không tạo migration đụng `orders`).
- Còn thiếu hoặc blocker: bảng `newsletter_subscribers` sẽ được tạo cùng index unique `email` ở TASK 5.
- Bước tiếp theo / thành viên phụ thuộc: chuyển sang TASK 3 & TASK 5 (Storefront cache/escape/whitelist, trang công khai & Newsletter).
