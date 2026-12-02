# Frontend phase 05 — Admin

## Mục tiêu và công việc

Dashboard/report; CRUD catalog; danh sách/chi tiết/filters đơn hàng; quản lý returns và users theo role/status. Mỗi POST/PATCH có lỗi validation, quyền bị từ chối, success, empty state và phân trang; action chỉ hiện khi server cho phép.

## File hiện có / điểm cần cập nhật

- Views có: `resources/views/admin/dashboard.blade.php`, `admin/reports/revenue.blade.php`, `admin/orders/index.blade.php`, `admin/orders/show.blade.php`, `admin/users/index.blade.php`.
- Còn placeholder: `resources/views/admin/placeholder.blade.php`; chưa có thư mục `admin/products/`, `admin/categories/`, `admin/vouchers/`, `admin/returns/` trong inventory hiện tại.
- Layout: `resources/views/layouts/admin.blade.php`, `resources/views/layouts/partials/admin-sidebar.blade.php`, `admin-topbar.blade.php`.
- MVC liên quan: Controllers `Admin/DashboardController`, `Admin/ReportController`, `Admin/OrderController`, `Admin/UserController`; `RevenueCalculationService`; cần thêm Catalog Controller/Views và Admin Returns index theo contract.

## Luồng MVC thuần

Route `/admin/*` → `auth`, `active`, `admin` middleware → route-specific FormRequest/Policy → Admin Controller lọc/phân trang và eager-load → Service xử lý báo cáo/chuyển trạng thái/hủy → Models/transaction/history → Controller trả Blade hoặc redirect. Không viết quyền, quy tắc chuyển trạng thái, tổng doanh thu hoặc cập nhật stock trong Blade/JS.

## Trạng thái hiện tại

Nhóm xác nhận FE đã bàn giao. Lần đọc checkout trước cho thấy Dashboard/revenue/orders/users có View, còn Catalog trỏ placeholder và chưa có danh sách Admin Returns riêng. Đối chiếu branch FE mới nhất trước khi mở lại việc; ghi nhận đây là sai khác code/branch cần reconcile, không tự đổi UI contract trong lúc BE triển khai.
