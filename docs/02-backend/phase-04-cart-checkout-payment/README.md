# Backend phase 04 — Cart, checkout and payment

Phạm vi: giỏ guest/user, áp dụng coupon, checkout idempotent, thanh toán, IPN và timeout. TV2 triển khai; cần dùng hợp đồng `CouponService` của TV1 và để TV1 ghép routes.

## Task implementation records

## 2026-12-13 — TV2 / TASK 6: Dữ liệu Checkout và Payment — Chờ kiểm thử

- File đã sửa: `app/Enums/PaymentMethod.php`, `app/Http/Requests/Checkout/CheckoutFormRequest.php`, `app/Services/CartService.php`, `app/Http/Controllers/CheckoutController.php`, `app/Http/Controllers/OrderController.php`, `resources/views/storefront/checkout.blade.php`, `resources/views/storefront/orders/index.blade.php`, `resources/views/storefront/orders/show.blade.php`.
- Luồng MVC: GET `/checkout` → middleware auth/active hiện có → `CheckoutController@index` → `CartService::checkoutSummary()` đọc giỏ/sản phẩm từ DB và tính tiền bằng minor units → controller nạp `user_addresses` cùng `PaymentMethod` enum → Blade render dữ liệu. GET `/orders/{order}` → `OrderController@show` nạp đơn/payment từ DB, ánh xạ `PaymentMethod`/`PaymentStatus` enum và truyền hạn UTC cùng thời gian hiển thị theo `config('app.display_timezone')` (`Asia/Ho_Chi_Minh`).
- Tóm tắt checkout lấy tên, ảnh, số lượng và giá hiện hành từ các dòng giỏ/sản phẩm DB; địa chỉ mặc định đã lưu chỉ điền sẵn vào các trường hiện có. POST contract vẫn là `recipient_name`, `phone`, `province`, `district`, `ward`, `address_line`, `note`, `payment_method`, `idempotency_key`; không yêu cầu `address_id`.
- Payment status và expiry render từ `orders`/`payments`; countdown JS chỉ tính thời gian và cập nhật nội dung hiển thị, không POST, không gọi API, không đổi status/hủy đơn.
- Không đổi URL, route, schema, migration hoặc payload — **không đổi contract**. Không sửa `routes/web.php`.
- Đã xác minh: Pint trên các PHP file đổi, `php -l` cho Enum/Controller/FormRequest/Service, `php artisan view:cache`, `git diff --check` đều đạt. Chưa chạy test suite hoặc kiểm tra bằng browser/MySQL.
- Bước tiếp theo: TV2 TASK 7 bổ sung/chạy test checkout, payment display/status; sau khi Docker/MySQL test sẵn sàng xác minh saved-address prefill và trạng thái expired/pending thực tế.

## 2026-12-11 — TV2 / Thanh toán online, timeout, hủy và tồn kho — Chờ kiểm chứng DB

- File tạo/sửa: `app/Services/CancellationService.php`, `app/Services/StockService.php`, `app/Services/ReturnInventoryService.php`, `app/Services/AdminCatalogService.php`, `app/Http/Controllers/PaymentCallbackController.php`, `app/Console/Commands/ExpireOnlinePayments.php`, `app/Services/OrderPlacementService.php`; migration mới `database/migrations/2026_12_11_000001_add_unique_payment_transaction_code.php`.
- Luồng thực tế: đơn online lưu hạn từ `created_at + 30 phút`; command `payments:expire-online` chạy mỗi phút, `chunkById(100)`, mỗi đơn vào transaction riêng trong `CancellationService`, khóa order rồi payments và kiểm tra lại trạng thái/hạn. Callback HMAC dùng `hash_equals`, đối chiếu `order_code`, amount của payment/order bằng đơn vị tiền nguyên, khóa order → payments; callback trễ không khôi phục trạng thái đơn và đưa giao dịch vào `refund_pending`/`needs_reconciliation`.
- `CancellationService` giữ các public method hiện dùng, trim/validate lý do hủy, ghi trạng thái/history và gọi `StockService`. `StockService` hiện là nơi duy nhất cập nhật `products.stock`; hoàn kho hủy đơn và đổi trả dùng `insertOrIgnore` theo unique movement, chỉ tăng stock khi movement mới được ghi. `ReturnInventoryService` chỉ gọi hoàn kho khi yêu cầu đã `inspected`, khóa order → return request → return items → products. Điều chỉnh tồn kho admin đi qua `StockService::adjustByAdmin()`.
- Schema hiện thiếu unique index cho `payments.transaction_code`, nên thêm migration mới, không sửa migration cũ. Migration dừng có thông báo nếu còn mã giao dịch trùng để cần đối soát trước khi triển khai.
- Đã xác minh tĩnh: PHP lint, Pint và `git diff --check` đạt; tìm kiếm xác nhận mọi lệnh cập nhật stock trong `app/` nằm trong `StockService`. Chưa chạy test suite hoặc migration trên MySQL.
- Bước tiếp theo: chạy migration trên DB dev sau khi kiểm tra mã giao dịch trùng; TV1 giữ route callback/CSRF contract đã khai báo, TV3 dùng `StockService::restockForReturnItem()` khi xác nhận hàng đổi trả đã kiểm tra.

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.
