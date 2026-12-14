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
# 1. Cài đặt các thư viện PHP
composer install

# 2. Cài đặt và đóng gói tài nguyên frontend
npm install
npm run build

# 3. Tạo file cấu hình môi trường .env (nếu chưa có)
cp .env.example .env
php artisan key:generate

# 4. Khởi chạy Docker MySQL (nếu dùng Docker)
docker compose up -d

# 5. Chạy migration và nạp dữ liệu mẫu chuẩn kế toán
php artisan migrate:fresh --seed --seeder=FurnitureShopSeeder

# 6. Khởi động máy chủ phát triển
php artisan serve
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

Compose sẽ khởi động MySQL, chạy migration và dữ liệu mẫu, mở ứng dụng tại [http://localhost:8000](http://localhost:8000), phpMyAdmin tại [http://localhost:8080](http://localhost:8080), và chạy scheduler để tự hủy đơn online quá hạn. MySQL được ánh xạ ra máy host tại cổng `3307`.

Xem log bằng `docker compose logs -f app scheduler`. Dừng các container bằng `docker compose down`; lệnh này giữ lại dữ liệu MySQL trong volume `dbdata`.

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
