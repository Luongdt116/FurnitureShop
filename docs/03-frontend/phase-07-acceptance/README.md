# Frontend phase 07 — Acceptance

## Mục tiêu và công việc

Regression tích hợp sau khi FE đã bàn giao: responsive, điều hướng/route names, validation, empty/error/success, quyền, pagination, form submission, chatbot cards và history. Đối chiếu FE tracker với BE tracker; ghi bằng chứng browser/test, không tự mở lại UI design nếu không có mismatch được xác nhận.

## File cần cập nhật

- Kết quả và ngày xác minh: `docs/03-frontend/progress-frontend.md`.
- Dependency/endpoint mismatch: `docs/features/team-integration/route-contracts/`.
- Test tự động (nếu có): `tests/Feature/` và các kiểm tra frontend hiện hữu; không ghi “đã kiểm thử” nếu chỉ mới đọc code hoặc chạy lint.

## Luồng kiểm tra MVC

Chạy browser request qua route thật → middleware → FormRequest/Policy → Controller/Service/Model → Blade/JSON → thao tác/feedback ở browser. Kiểm tra cả GET và POST/PATCH/DELETE; xác nhận server là nguồn trạng thái và dữ liệu. Ghi route, vai trò, bước thao tác, kết quả mong đợi/thực tế và ảnh/log/test id làm bằng chứng.


## Chuẩn giao diện bắt buộc: Tuan6

Nguồn chuẩn duy nhất là `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2` (`index.html`, `admin.html`, `css/base.css`, `css/storefront.css`, `css/admin.css`, `css/chatbot.css`). Blade phải giữ đúng thứ tự section, hệ lưới, chiều rộng, khoảng cách, màu nền/nút, font, hiệu ứng và responsive của mẫu; chỉ thay dữ liệu tĩnh bằng dữ liệu Laravel. Dùng đúng class/id hiện có trong mẫu, không tự tạo bộ giao diện thay thế. Các link có thể điều hướng qua route MVC riêng, không chuyển ứng dụng thành SPA.

Tối ưu tải mà không đổi diện mạo: dùng entrypoint CSS/JS theo storefront/admin; chỉ nạp CSS thương mại ở trang cart/checkout/account/order/return; chỉ nạp module JS khi trang có phần tử tương ứng; ảnh dưới màn hình dùng `loading="lazy"`, ảnh hero dùng `fetchpriority="high"` và `decoding="async"`; không trì hoãn font/ảnh LCP theo cách làm thay đổi bố cục. Bootstrap và Font Awesome giữ cùng phiên bản giữa hai layout.
