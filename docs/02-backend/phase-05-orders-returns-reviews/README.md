# Backend phase 05 — Orders, returns and reviews

Phạm vi: tra cứu đơn, danh sách/chi tiết đơn, hủy, đổi trả, hoàn tiền và đánh giá. TV3 phụ trách; cần chốt Enum, `CancellationService` và `StockService` với TV2 trước khi hoàn thiện luồng thay đổi trạng thái/kho.

## Trạng thái hiện tại

TV3 Task 2 (đơn khách và tra cứu vãng lai) **Đạt** trên nhánh `Duc_Luong` ngày 2026-12-11. TV3 Task 3 (đổi trả, hoàn tiền và đánh giá) **Đạt** ngày 2026-12-11: dùng schema hiện có, ảnh bằng chứng mới lưu private, truy cập ảnh có kiểm quyền, stock chỉ thay đổi ở bước hoàn tất sau kiểm tra. Feature test và full suite đều đạt.

## Task implementation records

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.

## 2026-12-10 — TV3 / TASK 1: khảo sát schema ảnh bằng chứng — Đạt (khảo sát)

- File tạo mới: Không có file ứng dụng hoặc migration mới.
- File đã sửa: `docs/02-backend/phase-05-orders-returns-reviews/README.md`, `docs/01-system-design/backend/README.md`, `docs/02-backend/phase-00-planning/README.md`, `docs/01-system-design/CHANGELOG.md`, `docs/features/team-integration/progress/progress-backend.md` (ghi nhận kết quả khảo sát).
- File nguồn đã đối chiếu: `database/migrations/2026_11_21_000002_create_furniture_shop_schema.php`, `database/migrations/2026_11_26_000002_add_return_restock_movement_support.php`, `app/Models/ReturnRequest.php`, `app/Models/ReturnRequestItem.php`, `app/Http/Controllers/OrderController.php`, `app/Http/Controllers/ReturnRequestController.php`, `app/Http/Controllers/ReviewController.php`, `app/Http/Controllers/Admin/OrderController.php`, `app/Http/Controllers/Admin/UserController.php`, `app/Http/Controllers/ChatController.php`, `app/Services/ChatbotService.php`, `app/Services/ReturnInventoryService.php`, `resources/views/storefront/orders/show.blade.php`, `resources/js/chatbot/**/*` và `config/filesystems.php`.
- Luồng MVC thực tế: Form trong `orders/show` gửi file tùy chọn `evidence` → route đổi trả → `ReturnRequestController@store` xác thực file, quyền sở hữu đơn, sản phẩm/số lượng trong transaction → tạo `ReturnRequest`/`ReturnRequestItem`; đường dẫn được lưu ở `return_requests.evidence_image`. Hiện controller vẫn ghi file mới vào disk `public`; chuyển sang private disk và phục vụ có kiểm soát thuộc task triển khai đổi trả tiếp theo.
- Route/schema/service contract thay đổi: Không đổi contract. `return_requests.evidence_image` là `string(500) nullable`, phù hợp lưu một path; `return_requests.order_id` không unique nên vẫn hỗ trợ nhiều yêu cầu trên một đơn. Index hiện có gồm `(order_id, status)` và `user_id`; không thêm index khi chưa có query plan chứng minh cần thiết.
- Đã xác minh: Đối chiếu tĩnh migration, model, form, controller và filesystem config. Không chạy migration, truy vấn DB, EXPLAIN hay test trong task khảo sát; không cần thay schema nên không có migration mới.
- Còn thiếu hoặc blocker: `app/Enums/` chưa tồn tại trên nhánh đang khảo sát; cần đối chiếu enum/status contract TV2 trước khi triển khai các luồng trạng thái ở task kế tiếp. Upload ảnh mới hiện ở public disk, chưa đạt yêu cầu private.
- Bước tiếp theo / thành viên phụ thuộc: TV3 tiếp tục task đơn khách/tra cứu; trước khi hoàn thiện luồng return cần đổi upload ảnh mới sang private storage và route kiểm quyền, giữ tương thích dữ liệu legacy, đồng thời xác nhận Enum và service kho với TV2.

## 2026-12-10 — TV3 / TASK 2: đơn khách và tra cứu vãng lai — Chờ tích hợp

- File tạo mới: `app/Http/Controllers/OrderLookupController.php`; `app/Http/Requests/Orders/OrderIndexRequest.php`, `CancelOrderRequest.php`, `LookupOrderRequest.php`; `app/Policies/OrderPolicy.php`; `app/Support/OrderStatusDisplay.php`; `resources/views/storefront/orders/lookup.blade.php`.
- File đã sửa: `app/Http/Controllers/OrderController.php`, `app/Models/Order.php`, `app/Providers/AppServiceProvider.php`, `resources/views/storefront/orders/index.blade.php`, `resources/views/storefront/orders/show.blade.php`, `resources/views/layouts/partials/storefront-header.blade.php`; route handoff `docs/features/team-integration/route-contracts/route-contract-member-1.md`; system design/shared/frontend, changelog và backend progress tracker.
- Luồng MVC thực tế: `/orders` → `auth/active` → `OrderIndexRequest` → `OrderController@index` → `$request->user()->orders()` + `OrderPolicy` → pagination 8, `withCount`, snapshot item columns và `latestPayment()` → Blade. `/orders/{order}` truy vấn cùng quan hệ chủ đơn, Policy trả 404 khi không sở hữu, eager-load snapshot items/payment/history + actor và cấp cờ hành động server. Hủy → `CancelOrderRequest` trim/validate → scoped order + Policy → `CancellationService::cancelByCustomer()` → PRG; controller không đụng stock.
- Guest flow đã có controller/request/View: POST xác minh `order_code` + `contact` (SĐT/email), chuẩn hóa và `hash_equals`; sai thông tin trả cùng một thông báo. Thành công lưu đúng một `order_id` trong session 10 phút. GET chỉ tải order ID trong session, che phone/address, không cấp payment details. `orders-lookup` limiter giới hạn IP và IP + order code.
- Route/schema/service contract thay đổi: Không đổi schema. Handoff route cho TV1: thay GET closure `/orders-lookup` bằng `OrderLookupController@index`, thêm POST cùng URL tới `OrderLookupController@verify`, name `orders.lookup.verify`, middleware `throttle:orders-lookup`. Không sửa `routes/web.php` theo ownership. Form dùng field `order_code`, `contact`.
- Đã xác minh: `php -l` sạch trên 9 file PHP đã thêm/sửa; `git diff --check` sạch. Không chạy tests/DB do Docker daemon hiện không kết nối được; route guest chưa chạy end-to-end vì TV1 chưa ghép contract.
- Còn thiếu hoặc blocker: TV1 cần ghép GET/POST guest lookup vào `routes/web.php`; TV2 OrderStatus Enum chưa có trong nhánh này, nên `OrderStatusDisplay` hiện chỉ ánh xạ đúng năm giá trị đã có trong schema và cần chuyển sang Enum khi TV2 bàn giao. Kiểm thử yêu cầu thuộc task xác minh sau.
- Bước tiếp theo / thành viên phụ thuộc: Chờ TV1 tích hợp route contract và TV2 xác nhận Enum. Khi cả hai hoàn tất, kiểm tra GET/POST guest lookup cùng status mapping trong Docker, cập nhật lại trạng thái Task 2; chưa bắt đầu Task 3 trước khi người dùng xác nhận.

## 2026-12-11 — TV3 / TASK 2 cập nhật: ghép route lookup — Chờ TV2 và kiểm thử

- File đã sửa: `routes/web.php` (GET `/orders-lookup` → `OrderLookupController@index`; POST → `OrderLookupController@verify` với `throttle:orders-lookup`), `resources/views/storefront/orders/lookup.blade.php` (form dùng `route('orders.lookup.verify')`), `tests/Feature/Orders/CustomerOrderAndLookupTest.php` (route binding/throttle, phone lookup và che PII, lookup sai xóa session cũ, ownership danh sách/chi tiết, yêu cầu lý do và hủy qua service).
- Luồng MVC thực tế: guest GET → `OrderLookupController@index` → form Blade; POST → throttle → `LookupOrderRequest` → controller chuẩn hóa và xác minh order/contact → session 10 phút → redirect GET hiển thị kết quả đã che thông tin. Khách đăng nhập xem đơn qua route auth/active → `OrderController` scoped theo customer; hủy gọi `CancellationService`.
- Route/schema/service contract thay đổi: không đổi URI, field hay schema; route contract đã được ghép trên nhánh này. TV1 vẫn là owner chung của registry cho thay đổi tiếp theo.
- Đã xác minh: `php -l` cho route và test file sạch; `git diff --check` sạch. Chưa có kết quả runtime cho test mới vì Docker API trong phiên Codex từ chối kết nối.
- Còn thiếu hoặc blocker: TV2 `OrderStatus` Enum chưa có; adapter `OrderStatusDisplay` còn tạm. Chưa chạy `route:list`, feature test hoặc full test suite.
- Bước tiếp theo / thành viên phụ thuộc: lấy Enum TV2, chạy `docker compose exec app php artisan test --filter=CustomerOrderAndLookupTest`, sau đó full `php artisan test`, Pint và `route:list`. Chưa đóng Task 2/chuyển Task 3 cho tới khi đạt kiểm thử.

### 2026-12-11 update — nối Enum trạng thái TV2

- `App\Enums\OrderStatus` đã có trên `main` tại commit merge `398a87b`; các case dùng đúng năm giá trị status trong schema và cung cấp `label()`/`allowedNext()`.
- `App\Support\OrderStatusDisplay::labels()` hiện lấy value/label trực tiếp từ `OrderStatus::cases()`, nên bộ lọc và Views orders dùng chung nguồn trạng thái. Không đổi schema hoặc route contract.
- Sau khi Enum đã có trên nhánh, feature test riêng và full suite vẫn cần xác minh; kết quả cuối được ghi ở record hoàn tất bên dưới.

## 2026-12-11 — TV3 / TASK 2: đơn khách và tra cứu vãng lai — Đạt

- File sửa/bổ sung: `app/Http/Controllers/OrderController.php` (dùng `Gate::authorize()` đúng với base Controller hiện tại), `app/Support/OrderStatusDisplay.php` (label lấy từ Enum), `routes/web.php` (GET/POST tra cứu), `resources/views/storefront/orders/lookup.blade.php`, `tests/Feature/Orders/CustomerOrderAndLookupTest.php`; đồng bộ route contract và progress/system-design docs.
- Luồng MVC: khách đăng nhập xem danh sách được paginate và lọc bằng `OrderIndexRequest` → `OrderController@index` truy vấn các đơn thuộc user, eager-load snapshot/payment; chi tiết được scope theo user, tải lịch sử trạng thái/payment/items; hủy validate lý do và gọi `CancellationService`. Khách vãng lai GET nhận form, POST qua throttle xác minh mã đơn + email/SĐT, lưu xác minh có thời hạn trong session, redirect GET chỉ hiển thị dữ liệu đã che.
- Enum/contract: `OrderStatusDisplay` đọc năm status và label từ `App\Enums\OrderStatus`; không thêm status hoặc schema. Routes giữ URI `/orders-lookup`, field `order_code`/`contact`, tên POST `orders.lookup.verify`; không tự hủy đơn khi hết hạn thanh toán.
- Đã xác minh trong Docker: `php artisan test --filter=CustomerOrderAndLookupTest` **5 passed (37 assertions)**; toàn bộ `php artisan test` **35 passed (462 assertions)**; Pint `--test` **3 files passed**; `route:list --name=orders.lookup` hiển thị đúng GET và POST.
- Bước tiếp theo: Task 2 đã chốt. Task 3 (đổi trả/hoàn tiền/đánh giá) chưa bắt đầu; chờ người dùng xác nhận chuyển task.

## 2026-12-11 — TV3 / TASK 3: đổi trả, hoàn tiền và đánh giá — Đạt

- File sửa/tạo: `app/Http/Controllers/ReturnRequestController.php` (private evidence storage + endpoint có kiểm quyền), `app/Http/Controllers/ReviewController.php` (kiểm lại ownership/trạng thái dưới transaction và xử lý review trùng), `app/Http/Controllers/Admin/OrderController.php` (thông báo chính xác theo bước return), `routes/web.php`, `resources/views/storefront/returns/show.blade.php`, `resources/views/admin/orders/show.blade.php`, `tests/Feature/Orders/ReturnsAndReviewsTest.php`; hợp đồng được ghi tại `route-contract-member-1.md`, shared/frontend design và progress tracker.
- Luồng MVC: khách gửi form ở `orders/show` → `ReturnRequestController@store` validate hình thức/lý do/file/items, khóa đơn và dòng hàng của đúng chủ đơn, kiểm số lượng còn lại đã trừ các yêu cầu đang hoạt động; trong transaction tạo `ReturnRequest` và `ReturnRequestItem`, không cập nhật stock. Danh sách/chi tiết chỉ query yêu cầu thuộc order/user. Ảnh mới vào private `local` disk; GET evidence yêu cầu `auth/active`, chỉ chủ đơn hoặc admin xem được, stream `private, no-store`; đường dẫn legacy được phục vụ qua endpoint có kiểm quyền. Admin chuyển `requested → approved → received → inspected → completed`; chỉ `inspected → completed` gọi `ReturnInventoryService`, ghi `return_restocked` idempotent và cập nhật stock trong transaction. Refund chỉ hiện là hoàn tiền khi status completed và có amount. Review khóa đơn/dòng hàng, yêu cầu đúng user + product + order item trong đơn delivered; duplicate review trả validation error.
- Route/schema/service contract: thêm `GET /orders/{order}/returns/{returnRequest}/evidence` tên `orders.returns.evidence`; route trong nhóm `auth,active`, controller check ownership/admin. Không thêm schema/migration, không thêm status, không thêm unique constraint vào `return_requests.order_id`. Giữ field evidence JPEG/PNG/WebP tối đa 4 MB. Stock được ủy quyền cho service hiện có, không viết điều chỉnh stock trong controller.
- Đã xác minh trong Docker: `ReturnsAndReviewsTest` **4 passed (53 assertions)**; full `php artisan test` **39 passed (515 assertions)**; Pint `--test` đạt cho các file PHP Task 3.
- Bước tiếp theo: Task 3 đã chốt; Task 4 (admin đơn hàng/người dùng) chưa bắt đầu.
