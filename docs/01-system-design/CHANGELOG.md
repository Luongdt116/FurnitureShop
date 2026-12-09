# System design change log

Ghi thay đổi thiết kế và hợp đồng có ảnh hưởng tới phase tiếp theo. Đây là log nối tiếp; không dùng thay cho tracker task.

## 2026-12-02 — FE handoff và quy trình cập nhật BE

- Trạng thái: nhóm xác nhận FE hoàn tất và bàn giao cho BE.
- Cập nhật `frontend/README.md` thành bản đồ hệ thống FE: stack Blade/MVC, file layout/style/component, luồng theo phase, route/data contract và quy tắc UI Freeze.
- Tạo yêu cầu trong prompt BE để từng thành viên cập nhật phase README, tracker và design docs sau mỗi mục TASK; ghi file thật sự sửa/tạo, MVC flow, contract, evidence và bước kế tiếp.
- Mapping từng mục TV1/TV2/TV3 sang phase backend được ghi tại `docs/02-backend/README.md`; `PHASE_UPDATE_TEMPLATE.md` chuẩn hóa record để thành viên sau tiếp tục. Prompt yêu cầu cập nhật `backend/README.md` và changelog sau mỗi mục; cập nhật `shared/`/`frontend/` khi hợp đồng liên quan thay đổi.
- Nguồn kiểm tra: các View hiện có, route contract và prompt FE. Những ghi chú E2E/placeholder trước đó vẫn được giữ làm follow-up kỹ thuật, không được diễn giải thành thay đổi thiết kế.


## 2026-12-06 — BE V3 đồng bộ form FE và phân công tài liệu theo máy thành viên

- Chốt prompt V3 làm bản giao việc hiện hành. Ghi rõ tài liệu phải đọc chung và danh sách phase/route-contract riêng cho TV1, TV2, TV3 bằng đường dẫn tương đối từ repo; đường dẫn Tuan6 chỉ là tham khảo ngoài repo nếu máy đó có.
- Khớp checkout với payload hiện có: `recipient_name`, `phone`, `province`, `district`, `ward`, `address_line`, `note`, `payment_method`, `idempotency_key`; không ép `address_id` khi form không gửi.
- Khớp đổi trả với một ảnh `evidence`, tối đa 4 MB; ảnh mới phải lưu private, giữ tương thích dữ liệu legacy. Đánh giá giới hạn 1.000 ký tự ở Blade và Controller.
- Khóa PHPUnit về MySQL `furniture_test`; `Tests\TestCase` kiểm tra connection và hậu tố `_test` trước khi boot Laravel, ngăn migration nhầm database dev.
- Checkout chỉ chấp nhận `cod`/`online_demo`, bắt buộc idempotency key UUID; giao TV2 thay phép tính tiền float hiện có bằng decimal chính xác trước nghiệm thu.


## 2026-12-09 — Bổ sung yêu cầu báo cáo cuối kỳ

- Prompt BE V3 được bổ sung CI/CD, Unit/API/Feature tests, RBAC và yêu cầu ghi bằng chứng quy trình theo hướng dẫn LMS. TV1 sở hữu GitHub Actions CI/CD/deploy readiness; TV2/TV3 viết test và policy checks trong phạm vi module.
- Chốt phương án triển khai mặc định Google Cloud: Cloud Run, Cloud SQL, Artifact Registry, Secret Manager và Cloud Storage; local vẫn chạy Docker Compose. Chưa tạo tài nguyên cloud hay deploy khi chưa có quyền/ngân sách.
- Chuyển yêu cầu chatbot đích sang form nhập nhu cầu sản phẩm + Gemini server-side; backend chỉ đưa ra thẻ sản phẩm được kiểm chứng từ catalog DB. Form chatbot là delta FE riêng, giữ nguyên shell/theme website.
- Kiểm thử CI không gọi Gemini thật; dùng Http::fake. Các secret không commit, Cloud Run uploads phải lưu bền vững ngoài filesystem container.

## 2026-12-09 — Bổ sung hướng dẫn cấu hình Gemini chatbot

- Nêu cách tạo key trong Google AI Studio, cấu hình `.env`/`config/services.php`/Secret Manager, endpoint `generateContent`, header `x-goog-api-key`, giới hạn token/quota và xử lý lỗi. Làm rõ Gemini API key khác với CSRF/session token của khách và không bao giờ đi tới browser/log/Git.

## 2026-12-10 — TV3 TASK 1: xác minh schema ảnh bằng chứng đổi trả

- Đối chiếu migration, Model, Controller, Blade upload và filesystem: `return_requests.evidence_image` nullable đủ giữ path một ảnh; nhiều `return_requests` trên một order vẫn được phép; các index order/status và user đã có.
- Không tạo migration/index và không đổi contract. Phát hiện implementation hiện lưu ảnh mới trên public disk; yêu cầu lưu private và route có kiểm quyền vẫn là việc cần làm ở task triển khai đổi trả. Enum trong `app/Enums/` chưa hiện diện trên nhánh đã khảo sát, cần TV2 xác nhận trước khi phụ thuộc vào enum.
- Ghi nhận phase tại `docs/02-backend/phase-05-orders-returns-reviews/README.md` và tracker tại `docs/features/team-integration/progress/progress-backend.md`.

## 2026-12-10 — TV3 TASK 2: orders và guest lookup

- Tối ưu hóa MVC orders: canonical `Order::latestPayment()`, pagination 8, selected snapshot columns, `withCount`, eager loading fixed relations, `OrderPolicy` và FormRequest cho filter/cancel. Customer cancel delegates to `CancellationService::cancelByCustomer`.
- Thêm guest lookup controller/request/View với xác minh order code + phone/email, normalized `hash_equals`, generic failure, limiter, 10-minute exact-order session, masked contact/address and no payment details.
- Route contract GET/POST `/orders-lookup` được ghi cho TV1. `routes/web.php` hiện vẫn có GET closure và chưa có POST action; không đổi route chung trong task này. Status mapping đang chờ TV2 Enum.
- Verification: PHP lint passed for added/changed PHP files and `git diff --check` passed. Docker daemon was unavailable, so no DB-backed or browser verification was run; keep task status at “Chờ tích hợp”.
