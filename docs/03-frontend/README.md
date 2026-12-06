# 03 — Frontend

Tài liệu giao diện được sắp xếp theo giai đoạn từ thiết lập theme/layout đến từng luồng người dùng. Giao diện hiện dùng Blade, Bootstrap và các token/theme đã chốt; thay đổi cần giữ tính tương thích với code hiện tại.

Xem [tiến độ các phase Frontend](progress-frontend.md) để biết phần nào đã bàn giao, phần nào đã triển khai nhưng còn chờ xác minh, và phần nào chưa hoàn thành.

Các phase: `phase-01-setup/`, `phase-02-storefront/`, `phase-03-cart-checkout-account/`, `phase-04-orders-returns-reviews/`, `phase-05-admin/`, `phase-06-chatbot/`, `phase-07-acceptance/`.


## Nguồn chuẩn giao diện: Tuan6

- Storefront: `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2\index.html`.
- Admin: `D:\WORK\NAM4\3CDTH\Tuan6\Chuyen De Tong Hop 2\admin.html`.
- CSS tham chiếu: `css/base.css`, `css/storefront.css`, `css/admin.css`, `css/chatbot.css` trong cùng thư mục mẫu.
- Mọi phase phải giữ nguyên bố cục, thứ tự section, màu, nút, font, khoảng cách và hiệu ứng. Chỉ thay nội dung tĩnh bằng Blade/MVC và dữ liệu thật.
- Tối ưu tải bằng CSS/JS theo layout và trang, ảnh ngoài viewport lazy-load, ảnh hero ưu tiên tải; không thay đổi thiết kế để đạt tốc độ.
