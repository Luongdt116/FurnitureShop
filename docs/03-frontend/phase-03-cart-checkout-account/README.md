# Frontend phase 03 — Cart, Checkout và Account

## Mục tiêu và công việc

Giỏ khách/đăng nhập, cart drawer, cập nhật/xóa sản phẩm, checkout, trạng thái thanh toán online và account (hồ sơ, địa chỉ, auth/password reset). Hiển thị tổng tiền/trạng thái server trả về, validation/errors, empty cart và flash success; không giả lập lưu thành công.

## File hiện có / điểm cần cập nhật

- Views: `resources/views/storefront/cart.blade.php`, `checkout.blade.php`, `account.blade.php`, `storefront/auth/*.blade.php`.
- Drawer/header: `resources/views/layouts/partials/cart-drawer.blade.php`, `storefront-header.blade.php`.
- UI scripts: `resources/js/modules/cart.js`, `checkout.js`, `account-auth.js`, `payment-countdown.js`; chỉ cập nhật hiển thị và request form/fetch đã được route hỗ trợ.
- MVC liên quan: `routes/web.php`; Controllers `CartController`, `CheckoutController`, `AccountController`, `PasswordResetController`; Services `CartService`, `OrderPlacementService`; Models `Cart`, `Product`, `User`, `UserAddress`, `Order`, `Payment`.
- Backend cần tạo/chuẩn hóa theo prompt: `AuthController`, FormRequest và Policy tương ứng nếu chưa có.

## Luồng MVC thuần

GET `/cart`, `/checkout`, `/account/*` → route/middleware (`auth` khi cần) → Controller → Service/Model nạp giỏ/địa chỉ/order snapshot → trả Blade với dữ liệu đã tính/định dạng. POST/PATCH/DELETE → `@csrf` + FormRequest validate → Policy/ownership check → Controller gọi `CartService` hoặc `OrderPlacementService` → transaction ghi Model/database → redirect PRG với validation/flash. Countdown chỉ đọc `payment_expires_at`; server mới quyết định thanh toán/hết hạn. JavaScript không tính giá chuẩn, trừ stock hoặc tự hủy đơn.

## Trạng thái hiện tại

Các View và Controller chính đã có. Cần xác minh route closure auth/coupon, FormRequest/Policy và các trạng thái response; kiểm thử thao tác ở browser sau khi route/service tích hợp.


## Chuẩn giao diện bắt buộc: Tuan6

Nguồn chuẩn duy nhất là `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2` (`index.html`, `admin.html`, `css/base.css`, `css/storefront.css`, `css/admin.css`, `css/chatbot.css`). Blade phải giữ đúng thứ tự section, hệ lưới, chiều rộng, khoảng cách, màu nền/nút, font, hiệu ứng và responsive của mẫu; chỉ thay dữ liệu tĩnh bằng dữ liệu Laravel. Dùng đúng class/id hiện có trong mẫu, không tự tạo bộ giao diện thay thế. Các link có thể điều hướng qua route MVC riêng, không chuyển ứng dụng thành SPA.

Tối ưu tải mà không đổi diện mạo: dùng entrypoint CSS/JS theo storefront/admin; chỉ nạp CSS thương mại ở trang cart/checkout/account/order/return; chỉ nạp module JS khi trang có phần tử tương ứng; ảnh dưới màn hình dùng `loading="lazy"`, ảnh hero dùng `fetchpriority="high"` và `decoding="async"`; không trì hoãn font/ảnh LCP theo cách làm thay đổi bố cục. Bootstrap và Font Awesome giữ cùng phiên bản giữa hai layout.
