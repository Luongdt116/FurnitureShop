# Route contracts

Đây là tài liệu bàn giao để TV1 ghép route chung. Trước khi triển khai, đối chiếu route name và URI trong `routes/web.php`; không tự khai báo route trùng hoặc sửa file route chung song song.

## TV2 — Cart, auth và coupon

Giữ nguyên URI và route name hiện đang có trong `routes/web.php`; thay action closure bằng controller action tương ứng khi TV1 ghép route:

| Method | URI | Route name | Controller action | Middleware |
| --- | --- | --- | --- | --- |
| GET | `/login` | `login.show` | `AuthController@showLogin` | `web` |
| POST | `/login` | `login` | `AuthController@login` | `web` |
| GET | `/register` | `register.show` | `AuthController@showRegister` | `web` |
| POST | `/register` | `register` | `AuthController@register` | `web` |
| POST | `/logout` | `logout` | `AuthController@logout` | `web`, `auth` |
| POST | `/cart/coupon/apply` | `cart.coupon.apply` | `CartCouponController@apply` | `web`, `throttle:cart-write` |
| POST | `/cart/coupon/remove` | `cart.coupon.remove` | `CartCouponController@remove` | `web`, `throttle:cart-write` |

Giỏ hiện có dùng `CartController` cho `GET /cart`, `POST /cart/add`, `PATCH /cart/products/{product}`, `PATCH /cart/items/{cart}`, `DELETE /cart/items/{cart}`, `POST /cart/remove/{id}` và `POST /cart/clear`; giữ nguyên các tên route tương ứng trong route registry. Các thao tác giỏ là guest-enabled, FormRequest giới hạn số lượng 1–99 và service ràng buộc ownership theo `user_id` hoặc `session_id`.

`AuthController@login/register` lưu session ID guest trước khi xác thực và regenerate session, rồi gọi `CartService::mergeGuestCart()` trong transaction. Dòng trùng được giới hạn theo stock đã khóa; dòng hết hàng/ngừng bán được giữ ở guest session, thông báo rõ để khách xử lý. `CartCouponController` dùng `CouponService` với subtotal lấy lại từ DB; `OrderPlacementService` kiểm tra và redeem lại mã trong transaction đặt hàng. Không nhận discount/total từ browser.

Lệnh dọn giỏ guest: `cart:prune-guest`, xóa theo `chunkById(500)` các dòng guest quá hạn; lịch chạy hằng ngày được khai báo trong `routes/console.php`.

## TV2 — Checkout và đặt đơn

Giữ URI/name hiện tại khi ghép route chung:

| Method | URI | Route name | Controller action | Middleware |
| --- | --- | --- | --- | --- |
| GET | `/checkout` | `checkout.index` | `CheckoutController@index` | `web`, `auth`, `active` |
| POST | `/checkout/process` | `checkout.process` | `CheckoutController@store` | `web`, `auth`, `active`, `throttle:checkout` |

`CheckoutFormRequest` chỉ nhận dữ liệu giao nhận đã validate, `PaymentMethod` enum và UUID khớp session. Controller lưu UUID vào hidden field và giữ một nhóm nhỏ key đã hoàn tất để POST lặp redirect về cùng đơn. `OrderPlacementService` thực hiện PRG; trong transaction khóa coupon (nếu có), rồi product theo ID tăng dần, kiểm tra lại active/giá/discount/stock, snapshot địa chỉ và line items, tạo order/payment/history, gọi `StockService::deductForOrder()` và xóa các dòng giỏ đã đặt. Email chỉ được queue sau commit.
