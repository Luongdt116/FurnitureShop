# Backend phase 05 — Orders, returns and reviews

Phạm vi: tra cứu đơn, danh sách/chi tiết đơn, hủy, đổi trả, hoàn tiền và đánh giá. TV3 phụ trách; cần chốt Enum, `CancellationService` và `StockService` với TV2 trước khi hoàn thiện luồng thay đổi trạng thái/kho.

## Trạng thái hiện tại

TV3 Task 2 đã ghép GET/POST `/orders-lookup` theo route contract trên nhánh `Duc_Luong` ngày 2026-12-11. Task vẫn **chờ TV2 bàn giao `OrderStatus` Enum và kiểm thử trên Docker/MySQL `furniture_test`**; chưa chuyển sang Task 3.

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
