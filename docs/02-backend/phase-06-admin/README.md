# Backend phase 06 — Admin

Phạm vi: dashboard/báo cáo và catalog do TV1; đơn hàng, đổi trả và người dùng do TV3. Các luồng cập nhật trạng thái phải đi qua service/policy tương ứng và ghi lịch sử/audit theo hợp đồng.

## Task implementation records

Giữ nguyên scope/contract ở phần trên. Khi một task được mapping vào phase này và đạt, thêm dated record theo `../PHASE_UPDATE_TEMPLATE.md`; ghi đúng file tạo/sửa, MVC flow thực tế, contract, bằng chứng và bước tiếp theo.

## 2026-12-09 — TV1 / TASK 4: Dashboard, báo cáo và CSV — Đạt

- File tạo mới:
  - `app/Support/CsvSanitizer.php`
  - `app/Policies/RevenueReportPolicy.php`
  - `app/Http/Requests/Admin/RevenueReportFilterRequest.php`
  - `tests/Unit/Support/CsvSanitizerTest.php`
  - `tests/Feature/Admin/DashboardAndRevenueReportTest.php`
- File đã sửa:
  - `app/Services/RevenueCalculationService.php` (chuyển toàn bộ tổng hợp KPI, xu hướng 6 tháng `CONVERT_TZ`, tỷ trọng danh mục và phương thức thanh toán sang truy vấn tổng hợp trực tiếp trên MySQL với subquery hoàn tiền gom nhóm sẵn theo `order_id`, không nhân đôi dòng và không tải Collection đơn hàng vào RAM; bổ sung `cursorOrderReconciliation()` cho streaming CSV)
  - `app/Http/Controllers/Admin/DashboardController.php` (`Gate::authorize('reports.view')`, cache KPI summary TTL 5 phút qua `CacheKeys::adminDashboardSummary()`, tải 10 đơn gần nhất kèm `user:id,name`)
  - `app/Http/Controllers/Admin/ReportController.php` (`RevenueReportFilterRequest` giới hạn tối đa 366 ngày, `Gate::authorize('reports.export')`, ghi audit log, `streamDownload` kết hợp `cursor()`, UTF-8 BOM, chống CSV injection qua `CsvSanitizer`)
  - `app/Providers/AppServiceProvider.php` (đăng ký Gate `reports.view` và `reports.export` trỏ tới `RevenueReportPolicy`)
  - `routes/web.php` (bổ sung middleware `active` cho nhóm `/admin` và `throttle:export` cho `admin.reports.revenue.export`)
- Luồng MVC thực tế:
  - `GET /admin/dashboard` → `auth`, `active`, `admin` → `Gate::authorize('reports.view')` → `DashboardController@index` → `RevenueCalculationService` + `CacheKeys` → `admin.dashboard`.
  - `GET /admin/reports/revenue` → `auth`, `active`, `admin` → `RevenueReportFilterRequest` (<= 366 ngày) → `Gate::authorize('reports.view')` → `ReportController@revenue` → `RevenueCalculationService` (phân trang 15) → `admin.reports.revenue`.
  - `GET /admin/reports/revenue/export` → `auth`, `active`, `admin`, `throttle:export` → `RevenueReportFilterRequest` (<= 366 ngày) → `Gate::authorize('reports.export')` → `ReportController@exportRevenueCsv` (audit log + `streamDownload` + `cursorOrderReconciliation` + `CsvSanitizer` + UTF-8 BOM).
- Route/schema/service contract thay đổi: không đổi URL/route name hay cấu trúc dữ liệu View; bổ sung `RevenueCalculationService::cursorOrderReconciliation()` và Gate `reports.view` / `reports.export`.
- Đã xác minh:
  - `docker exec furniture_app php artisan test`: **19 passed (174 assertions)** trên MySQL `furniture_test` (kiểm chứng công thức kế toán đơn `delivered`+`paid`, đơn `cancelled` = 0, trần `refund_amount` `completed`, bỏ qua `exchange` và return đang chờ, chặn khoảng ngày > 366 ngày, chống CSV injection `= + - @`, RBAC `guest`/`customer`/`locked admin`/`active admin`).
  - `docker exec furniture_app ./vendor/bin/pint --test ...`: **PASS (57 files)**.
- Còn thiếu hoặc blocker: không có.
- Bước tiếp theo / thành viên phụ thuộc: chuyển sang TASK 6 (Admin CRUD Sản phẩm, Danh mục, Mã giảm giá & `CouponService`).
