# Frontend phase 04 — Orders, Returns và Reviews

## Mục tiêu và công việc

Khách xem danh sách/chi tiết đơn với snapshot, payment, địa chỉ, tracking và timeline; hủy phải có lý do; tạo nhiều yêu cầu đổi/trả cho một đơn; xem phản hồi/hoàn tiền; chỉ gửi review khi backend xác nhận đủ điều kiện. Thể hiện trạng thái theo enum backend, không tự suy diễn state trong JS.

## File hiện có / điểm cần cập nhật

- Views: `resources/views/storefront/orders/index.blade.php`, `orders/show.blade.php`, `returns/index.blade.php`, `returns/show.blade.php`.
- Review UI nằm trong `resources/views/storefront/orders/show.blade.php` và `resources/views/storefront/product-detail.blade.php`; chưa có riêng `storefront/reviews/*`.
- Style: `resources/css/modules/customer-commerce.css`, `storefront.css`.
- MVC liên quan: routes `orders.*`, `orders.returns.*`, `reviews.store`; Controllers `OrderController`, `OrderCancellationController`, `ReturnRequestController`, `ReviewController`; Services `CancellationService`, `ReturnInventoryService`; Models `Order`, `OrderItem`, `Payment`, `OrderStatusHistory`, `ReturnRequest`, `ReturnRequestItem`, `Review`.
- Backend cần tạo/chuẩn hóa theo prompt: `OrderTransitionService`, FormRequests, Policies và private evidence delivery nếu còn thiếu.

## Luồng MVC thuần

GET orders → `auth/active` middleware → Controller truy vấn quan hệ của user, eager-load payment/items/history/returns → truyền DTO/model đã chuẩn bị sang Blade. POST cancel/return/review → `@csrf` → FormRequest → Policy kiểm tra chủ đơn/item → Controller gọi `CancellationService` hoặc logic Return/Review → transaction cập nhật Model và lịch sử → redirect PRG với lỗi/thành công. Blade chỉ render điều kiện `$canCancel/$canReturn/$canReview` do server cấp; không tự quyết định quyền hoặc số lượng còn lại.

## Trạng thái hiện tại

Views order/return và progress cũ ghi đã triển khai các luồng chính; chưa có xác nhận end-to-end mới trên branch tích hợp. Đối chiếu trường ảnh bằng chứng public hiện có với contract private evidence mới trước khi đổi View.


## Chuẩn giao diện bắt buộc: Tuan6

Nguồn chuẩn duy nhất là `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2` (`index.html`, `admin.html`, `css/base.css`, `css/storefront.css`, `css/admin.css`, `css/chatbot.css`). Blade phải giữ đúng thứ tự section, hệ lưới, chiều rộng, khoảng cách, màu nền/nút, font, hiệu ứng và responsive của mẫu; chỉ thay dữ liệu tĩnh bằng dữ liệu Laravel. Dùng đúng class/id hiện có trong mẫu, không tự tạo bộ giao diện thay thế. Các link có thể điều hướng qua route MVC riêng, không chuyển ứng dụng thành SPA.

Tối ưu tải mà không đổi diện mạo: dùng entrypoint CSS/JS theo storefront/admin; chỉ nạp CSS thương mại ở trang cart/checkout/account/order/return; chỉ nạp module JS khi trang có phần tử tương ứng; ảnh dưới màn hình dùng `loading="lazy"`, ảnh hero dùng `fetchpriority="high"` và `decoding="async"`; không trì hoãn font/ảnh LCP theo cách làm thay đổi bố cục. Bootstrap và Font Awesome giữ cùng phiên bản giữa hai layout.
