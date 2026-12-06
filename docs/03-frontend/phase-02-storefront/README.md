# Frontend phase 02 — Storefront

## Mục tiêu và công việc

Hoàn thiện trang chủ, danh mục/lọc/tìm kiếm, chi tiết sản phẩm và các trang thông tin. View phải thể hiện loading/empty/error khi backend có thể trả các trạng thái đó; không hard-code giá, stock, chính sách hoặc đánh giá.

## File hiện có / điểm cần cập nhật

- Views: `resources/views/storefront/home.blade.php`, `catalog.blade.php`, `product-detail.blade.php`, `page.blade.php`.
- Component sản phẩm: `resources/views/components/product-card.blade.php`.
- Layout/menu/search: `resources/views/layouts/partials/storefront-header.blade.php`, `storefront-footer.blade.php`.
- CSS/JS: `resources/css/storefront.css`, `resources/css/base.css`, `resources/js/app.js`.
- MVC liên quan: `routes/web.php`; `app/Http/Controllers/StorefrontController.php`; Models `Product`, `Category`, `ProductImage`, `Review`.

## Luồng MVC thuần

GET `/`, `/catalog`, `/catalog/search`, `/product/{slug}` → route → middleware → `StorefrontController` → Eloquent query qua `Product`/`Category` (lọc, eager load, phân trang) → Controller truyền `$products`, `$categories`, filter và paginator vào Blade → Blade lặp dữ liệu và render component. Search suggestions trả JSON cho JS hiển thị; controller vẫn là nơi truy vấn và lọc. Form GET giữ filter trong query string; JavaScript không tự dựng business result.

## Trạng thái hiện tại

Phase FE đã bàn giao theo xác nhận nhóm. Khi BE tích hợp, đối chiếu payload thật từ Controller, empty/validation/pagination và kiểm tra trên trình duyệt. Route trang thông tin còn Closure là việc chuyển MVC phía BE, không đổi hợp đồng giao diện.


## Chuẩn giao diện bắt buộc: Tuan6

Nguồn chuẩn duy nhất là `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2` (`index.html`, `admin.html`, `css/base.css`, `css/storefront.css`, `css/admin.css`, `css/chatbot.css`). Blade phải giữ đúng thứ tự section, hệ lưới, chiều rộng, khoảng cách, màu nền/nút, font, hiệu ứng và responsive của mẫu; chỉ thay dữ liệu tĩnh bằng dữ liệu Laravel. Dùng đúng class/id hiện có trong mẫu, không tự tạo bộ giao diện thay thế. Các link có thể điều hướng qua route MVC riêng, không chuyển ứng dụng thành SPA.

Tối ưu tải mà không đổi diện mạo: dùng entrypoint CSS/JS theo storefront/admin; chỉ nạp CSS thương mại ở trang cart/checkout/account/order/return; chỉ nạp module JS khi trang có phần tử tương ứng; ảnh dưới màn hình dùng `loading="lazy"`, ảnh hero dùng `fetchpriority="high"` và `decoding="async"`; không trì hoãn font/ảnh LCP theo cách làm thay đổi bố cục. Bootstrap và Font Awesome giữ cùng phiên bản giữa hai layout.
