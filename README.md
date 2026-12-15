# AURA LIVING &bull; Cửa Hàng Nội Thất Bắc Âu Cao Cấp
> Hệ thống thương mại điện tử chuyên cung cấp các giải pháp nội thất Bắc Âu (Scandinavian) và Japandi cao cấp.  
> Được phát triển trên nền tảng **Laravel 13.x**, **Bootstrap 5.3.8**, **Font Awesome 6.4.0** và **Vite**.

---

![CI Status](https://github.com/Luongdt116/FurnitureShop/actions/workflows/ci.yml/badge.svg)

## 1. CÔNG NGHỆ & YÊU CẦU HỆ THỐNG
- **Ngôn ngữ**: PHP 8.3+
- **Framework**: Laravel 13.x
- **Cơ sở dữ liệu**: MySQL 8.0+ (hỗ trợ Docker Compose)
- **Frontend Framework**: Bootstrap 5.3.8, Font Awesome 6.4.0
- **Build tool**: Vite 6.x
- **Chuẩn thiết kế**: Aura Living Design System (`resources/css/tokens.css`)

---

## 2. HƯỚNG DẪN CÀI ĐẶT NHANH (QUICK START)

```bash
# 1. Cài đặt PHP/frontend dependencies
composer install
npm install
npm run build

# 2. Tạo file .env và APP_KEY nếu chưa có
cp .env.example .env
php artisan key:generate

# 3. Build và khởi chạy PHP-FPM + Nginx + MySQL
# Migration chạy tự động, không xóa dữ liệu hiện có
docker compose up --build -d

# 4. Tùy chọn: nạp tài khoản và sản phẩm mẫu một lần
# docker compose exec app php artisan db:seed --class=DemoAccountsSeeder --force
# docker compose exec app php artisan db:seed --class=DemoCatalogSeeder --force
```

Truy cập:
- **Giao diện Cửa hàng (Storefront)**: [http://localhost:8000](http://localhost:8000)
- **Bảng điều khiển Quản trị (Admin Dashboard)**: [http://localhost:8000/admin/dashboard](http://localhost:8000/admin/dashboard)
- **Báo cáo doanh thu chuẩn kế toán**: [http://localhost:8000/admin/reports/revenue](http://localhost:8000/admin/reports/revenue)

### Chạy bằng Docker Desktop 4.13.1

Mở Docker Desktop và chờ Docker Engine khởi động, sau đó mở PowerShell tại thư mục `FurnitureShop`:

```powershell
docker compose up --build -d
docker compose ps
```

Compose khởi động MySQL, chạy migration rồi phục vụ Laravel bằng PHP-FPM sau Nginx. Ứng dụng ở [http://localhost:8000](http://localhost:8000), phpMyAdmin ở [http://localhost:8080](http://localhost:8080), scheduler tự xử lý đơn online quá hạn. MySQL được ánh xạ ra máy host tại cổng `3307`.
Để giảm độ trễ đọc/ghi trên Docker Desktop Windows, cache, session, Blade đã biên dịch và log dùng named volume do Docker quản lý; volume MySQL `dbdata` không đổi. OPcache đang ở chế độ ưu tiên tốc độ: sau khi sửa PHP/Blade, chạy `docker compose restart app` để nạp mã mới. Sau khi sửa `.env` hoặc cấu hình Laravel, chạy `docker compose exec app php artisan config:clear` rồi restart app. Không dùng `docker compose down -v` nếu cần giữ dữ liệu database và các volume runtime. Demo seeders không tự chạy mỗi lần khởi động để tránh ghi đè dữ liệu mẫu. Khi cần nạp tài khoản và sản phẩm mẫu, chạy `docker compose exec app php artisan db:seed --class=DemoAccountsSeeder` và `docker compose exec app php artisan db:seed --class=DemoCatalogSeeder`.

Xem log bằng `docker compose logs -f app nginx scheduler`. Dừng các container bằng `docker compose down`; lệnh này giữ lại dữ liệu MySQL trong volume `dbdata`.

---

## 3. PHÂN CHIA NHIỆM VỤ NHÓM PHÁT TRIỂN

| Thành viên | Phân hệ phụ trách | Trạng thái |
| :--- | :--- | :--- |
| **Thành viên 1** | **Nền tảng chung, Storefront, Dashboard/Báo cáo và Admin Catalog**: middleware, cấu hình dùng chung, `routes/web.php`, trang cửa hàng, báo cáo doanh thu, sản phẩm/danh mục/coupons. | Theo phân công trong prompt hiện hành |
| **Thành viên 2** | **Giỏ hàng, Checkout, Thanh toán, Tài khoản và Kho**: `CartService`, `OrderPlacementService`, `CancellationService`, `StockService` và các luồng liên quan. | Theo phân công trong prompt hiện hành |
| **Thành viên 3** | **Tra cứu và quản lý đơn, Đổi trả, Đánh giá, Chatbot và Admin Đơn/Đổi trả/Người dùng**. | Theo phân công trong prompt hiện hành |

---

## 4. TÀI LIỆU DÀNH CHO THÀNH VIÊN TRONG NHÓM

Tài liệu được sắp xếp theo giai đoạn và có route contract, prompt FE/BE cùng tiến độ bàn giao:
👉 **[Mở bản đồ tài liệu dự án](docs/README.md)**

---

## 5. TÀI KHOẢN MẪU ĐỂ KIỂM THỬ (DEMO CREDENTIALS)
- **Quản trị viên (Admin)**: `admin@auraliving.vn` | Mật khẩu: `admin123`
- **Khách hàng mẫu (Customer)**: `customer@gmail.com` | Mật khẩu: `password123`

Nếu database chưa có hai tài khoản mẫu, tạo riêng chúng bằng `php artisan db:seed --class=DemoAccountsSeeder`.
Để tạo danh mục và năm sản phẩm mẫu cho kiểm tra giỏ hàng, chạy `php artisan db:seed --class=DemoCatalogSeeder`.
