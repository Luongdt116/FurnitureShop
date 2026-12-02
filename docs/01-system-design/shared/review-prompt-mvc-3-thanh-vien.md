# Rà soát prompt MVC 3 thành viên và hiện trạng FurnitureShop

Ngày rà soát: 28/11/2026  
Nguồn yêu cầu: `Prompt Furnitureshop Mvc 3 Thanh Vien.md` (tệp nguồn bên ngoài workspace; tài liệu này là bản đối chiếu trong dự án).

## Kết luận

Prompt có nhiều yêu cầu tốt về UI freeze, MVC, eager loading, bảo mật, transaction, trạng thái đơn và chatbot. Có thể dùng làm checklist sau khi nhóm thống nhất hợp đồng và thứ tự ưu tiên. Chưa nên đưa nguyên văn cho một thành viên triển khai toàn bộ vì prompt đang gộp ba phạm vi lớn, có hợp đồng xung đột với nhau và một số đường dẫn/schema không khớp dự án hiện tại.

## Các cập nhật tương thích đã đưa vào mã nguồn

- `AppServiceProvider`: Bootstrap 5 pagination, cảnh báo lazy loading (ném lỗi ở dev, ghi log model/quan hệ ở production), phát hiện thuộc tính bị loại âm thầm khi mass assignment ở non-production, và chặn lệnh destructive ở production.
- `Product`: thêm local scope `active()` và áp dụng cho storefront, tìm kiếm, chatbot, giỏ hàng; không dùng global scope.
- Các vòng lặp đổi trả và ảnh giỏ hàng đã được tối ưu trong các thay đổi hiện tại; dashboard/báo cáo giảm eager load không cần thiết.
- Migration `chat_messages.metadata` đã tồn tại. Không tạo migration trùng.

## Đối chiếu chính

| Nhóm yêu cầu | Hiện trạng dự án | Nhận xét |
| --- | --- | --- |
| UI freeze / Blade | Đã có theme walnut/champagne, layouts storefront/admin, Bootstrap/Vite và các view đơn hàng, catalog, tài khoản | Giữ UI hiện tại. Các ID/đường dẫn mới trong prompt cần ánh xạ, không đổi hàng loạt trước khi thống nhất. |
| N+1 | Nhiều truy vấn đã eager load; các màn chính được rà soát và `preventLazyLoading` đã bật | Cần chạy request trên Docker để bắt những lazy load còn sót và đo query count; phiên này chưa kết nối được Docker API. |
| Phân trang | Đơn khách 8, admin 15, tài khoản admin 15, báo cáo 15; prompt đề xuất 10/20 | Chốt một cỡ trang với nhóm trước khi đổi vì ảnh hưởng UI và số request. |
| Tuyến đường | Tất cả routes đang ở `routes/web.php`; khách dùng `/orders`, sản phẩm dùng `/product/{slug}` | Prompt mới yêu cầu chia 3 route file, dùng `/account/orders` và `/san-pham/{slug}`. Đây là thay đổi hợp đồng có thể gây conflict/đứt link; cần chuyển có tương thích hoặc thống nhất redirect trước. |
| Admin catalog/voucher | Products, categories, vouchers hiện là placeholder; integration guide cũ giao catalog cho TV2 và voucher cho TV3 | Prompt mới chuyển catalog về TV1. Cần cập nhật phân công chính thức trước khi triển khai để tránh hai thành viên sửa cùng controller/view/route. |
| Guest order lookup | `/orders-lookup` hiện chỉ trả view tài khoản, chưa xác minh mã đơn/email/SĐT | Chưa đạt prompt; cần endpoint POST, throttle, xác minh kín và session đã xác thực đơn. |
| Đổi trả | Một ảnh bằng chứng tối đa 5 MB trên public disk; prompt mới yêu cầu tối đa 5 ảnh, 4 MB, private disk và route policy | Schema hiện có một cột `evidence_image`; muốn nhiều ảnh phải thống nhất và thêm schema mới. Không sửa migration cũ. |
| Admin returns/users | Đổi trả được xử lý từ trang chi tiết đơn; chưa có danh sách `/admin/returns`. User controller đã ngăn admin tự khóa/hạ quyền và khóa admin hoạt động cuối, nhưng chưa yêu cầu mật khẩu hiện tại | Cần chốt phạm vi và xác thực lại mật khẩu trước khi bổ sung. |
| Trạng thái đơn | Luồng trạng thái đặt trong controller dưới dạng mảng; chưa có Enum/`OrderTransitionService` | Prompt nên chốt chủ sở hữu service và chuyển quy tắc tập trung mà không làm đổi hợp đồng hủy của TV2. |
| Review constraints | `reviews.order_item_id` đã unique; còn unique `(user_id, product_id)` | Unique `order_item_id` đã ngăn review trùng item và mạnh hơn unique `(user_id, order_item_id)` về trùng item. Không thêm index/constraint trùng; cân nhắc unique `(user_id, product_id)` hiện tại có đang cấm khách review nhiều lần mua cùng sản phẩm hay không. |
| Indexes | Đã có `payments(order_id)`, `return_requests(order_id,status)`, `reviews(product_id,status)`, timeline chat theo `(conversation_id,created_at)`; FK đã tạo index cho một số cột | Danh sách index trong prompt không được áp dụng mù quáng. Đối chiếu migrations hiện tại và dùng `EXPLAIN` trước migration bổ sung. |
| Chat metadata | Migration metadata JSON và cast model đã có | Đạt phần lưu metadata ở schema; cần kiểm tra hydrate lịch sử, limiter/CSRF, giới hạn 500 ký tự và query count khi Docker hoạt động. |
| Cache/queue/hạ tầng | Compose đang dùng `php artisan serve`, file cache/session và queue `sync` | Đây là môi trường dev. Redis, queue worker, Nginx/PHP-FPM, OPcache và tải production cần một cấu hình riêng; không bật Redis nếu service chưa có. |

## Mâu thuẫn cần sửa trong prompt trước khi coi là hợp đồng cuối

1. **UI freeze với route/ID mới:** prompt yêu cầu không đổi class/ID nhưng đồng thời quy định nhiều ID, URL và cấu trúc mới khác ứng dụng hiện tại. Thêm bảng ánh xạ ID/route cũ → mới, giữ tương thích URL đang dùng.
2. **Route ownership:** `web.php` hiện do nền tảng giữ; prompt mới yêu cầu TV1 chia file và đồng thời mỗi thành viên sở hữu route riêng. Nêu rõ ai tạo file, ai ghép registry và thời điểm tích hợp.
3. **Hợp đồng `CancellationService`:** phần hợp đồng chung dùng `CancelledBy` enum; phần TV2 dùng tham số reason trước enum; code hiện tại cũng có chữ ký riêng. Chọn đúng một chữ ký và cập nhật cả callers trước khi triển khai.
4. **Ảnh bằng chứng:** yêu cầu 5 ảnh nhưng chỉ định thêm `chat_messages.metadata`, không có migration cho cách lưu nhiều ảnh đổi trả. Cần quyết định bảng con/JSON và disk riêng tư.
5. **Chỉ mục:** một số index đã tồn tại hoặc được tạo tự động bởi FK. Prompt yêu cầu “chỉ thêm nếu thiếu”; nên ghi rõ tên/index hiện hữu và cách xác minh tránh duplicate.
6. **Ngân sách query:** nêu cách tính query (có/không tính session, auth, paginator count, query monitor) và route cụ thể; ngưỡng tuyệt đối `<=8/<=12` nếu không định nghĩa sẽ khó kiểm chứng.
7. **Số liệu Dashboard/CSV:** prompt vừa yêu cầu tổng hợp SQL, vừa yêu cầu dữ liệu quan hệ/service. Nêu rõ nguồn dữ liệu và công thức để không tái tạo hai bộ logic kế toán.

## Thứ tự áp dụng khuyến nghị

1. Chốt hợp đồng route, enum/service, ownership module, evidence schema và đường dẫn tương thích.
2. Hoàn thiện các luồng thiếu bảo mật/chức năng: guest lookup, admin returns list, private evidence, admin password confirmation.
3. Áp dụng dashboard/report/query hardening, indexes sau `EXPLAIN`, query budgets có phép đo.
4. Chạy Feature tests, Pint và audit dependency bên trong Docker; sau đó mới benchmark và điều chỉnh cache/queue/hạ tầng.

Không có migration, seed hoặc thay đổi dữ liệu nào được thực hiện trong đợt rà soát này.
