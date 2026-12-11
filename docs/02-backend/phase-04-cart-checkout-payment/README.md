# Backend phase 04 — Cart, checkout and payment

Phạm vi: giỏ guest/user, áp dụng coupon, checkout idempotent, thanh toán, IPN và timeout. TV2 triển khai; cần dùng hợp đồng `CouponService` của TV1 và để TV1 ghép routes.

## Task implementation records

## 2026-12-11 — TV2 / Thanh toán online, timeout, hủy và tồn kho — Chờ kiểm chứng DB

- File tạo/sửa: `app/Services/CancellationService.php`, `app/Services/StockService.php`, `app/Services/ReturnInventoryService.php`, `app/Services/AdminCatalogService.php`, `app/Http/Controllers/PaymentCallbackController.php`, `app/Console/Commands/ExpireOnlinePayments.php`, `app/Services/OrderPlacementService.php`; migration mới `database/migrations/2026_12_11_000001_add_unique_payment_transaction_code.php`.
- Luồng thực tế: đơn online lưu hạn từ `created_at + 30 phút`; command `payments:expire-online` chạy mỗi phút, `chunkById(100)`, mỗi đơn vào transaction riêng trong `CancellationService`, khóa order rồi payments và kiểm tra lại trạng thái/hạn. Callback HMAC dùng `hash_equals`, đối chiếu `order_code`, amount của payment/order bằng đơn vị tiền nguyên, khóa order → payments; callback trễ không khôi phục trạng thái đơn và đưa giao dịch vào `refund_pending`/`needs_reconciliation`.
- `CancellationService` giữ các public method hiện dùng, trim/validate lý do hủy, ghi trạng thái/history và gọi `StockService`. `StockService` hiện là nơi duy nhất cập nhật `products.stock`; hoàn kho hủy đơn và đổi trả dùng `insertOrIgnore` theo unique movement, chỉ tăng stock khi movement mới được ghi. `ReturnInventoryService` chỉ gọi hoàn kho khi yêu cầu đã `inspected`, khóa order → return request → return items → products. Điều chỉnh tồn kho admin đi qua `StockService::adjustByAdmin()`.
- Schema hiện thiếu unique index cho `payments.transaction_code`, nên thêm migration mới, không sửa migration cũ. Migration dừng có thông báo nếu còn mã giao dịch trùng để cần đối soát trước khi triển khai.
- Đã xác minh tĩnh: PHP lint, Pint và `git diff --check` đạt; tìm kiếm xác nhận mọi lệnh cập nhật stock trong `app/` nằm trong `StockService`. Chưa chạy test suite hoặc migration trên MySQL.
- Bước tiếp theo: chạy migration trên DB dev sau khi kiểm tra mã giao dịch trùng; TV1 giữ route callback/CSRF contract đã khai báo, TV3 dùng `StockService::restockForReturnItem()` khi xác nhận hàng đổi trả đã kiểm tra.

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.
