# 02 — Backend

Backend được chia theo luồng triển khai để dễ bàn giao và tránh hai thành viên cùng sửa một phần.

Prompt hiện hành là [`phase-00-planning/PROMPT_BE_FURNITURESHOP_V3.docx`](phase-00-planning/PROMPT_BE_FURNITURESHOP_V3.docx), có **Phase Map riêng cho TV1, TV2, TV3**. Hướng dẫn đọc tài liệu bắt buộc theo từng thành viên nằm tại [`phase-00-planning/README.md`](phase-00-planning/README.md); Chỉ dùng V3 làm hợp đồng hiện hành; không giao việc bằng prompt cũ. Mỗi phase chỉ rõ mục tiêu, luồng MVC thuần, file hiện có cần đọc và file cần tạo/cập nhật nếu thiếu. Sau từng mục TASK, ghi các file thực sự đã sửa/tạo và bằng chứng vào [tracker Backend](../features/team-integration/progress/progress-backend.md); đối chiếu [tracker Frontend](../03-frontend/progress-frontend.md) trước khi tích hợp View.

| Giai đoạn | Phạm vi chính |
| --- | --- |
| `phase-00-planning/` | Prompt backend tổng thể và hợp đồng phân công. |
| `phase-01-foundation/` | Middleware, bảo mật, limiter, helper dùng chung và route registry. |
| `phase-02-auth-account/` | Đăng nhập, hồ sơ, địa chỉ và quyền truy cập. |
| `phase-03-catalog-inventory/` | Storefront/catalog, sản phẩm, tìm kiếm, coupon và tồn kho. |
| `phase-04-cart-checkout-payment/` | Giỏ hàng, đặt hàng, thanh toán và timeout. |
| `phase-05-orders-returns-reviews/` | Đơn hàng, đổi trả, hoàn tiền và đánh giá. |
| `phase-06-admin/` | Dashboard và chức năng quản trị. |
| `phase-07-chatbot/` | Tư vấn sản phẩm và lịch sử hội thoại. |
| `phase-08-verification/` | Unit/API/Feature tests, query budget, EXPLAIN, CI evidence và bàn giao. |

CI/CD và kế hoạch Google Cloud được ghi tại `docs/05-deployment/README.md`.

Giai đoạn có thể được thực hiện song song khi các service, enum và route contract phụ thuộc đã được chốt. TV1 là người ghép `routes/web.php`.

## Bắt buộc cập nhật sau từng TASK

Mỗi numbered task trong prompt có phase README đích. Dùng mapping dưới đây sau khi task đạt; nếu task chạm nhiều phase, ghi vào tất cả phase tương ứng.

| Task | Phase README |
| --- | --- |
| TV1-1 survey/index | `phase-00-planning/`, `phase-01-foundation/` |
| TV1-2 shared foundation | `phase-01-foundation/` |
| TV1-3 storefront | `phase-03-catalog-inventory/` |
| TV1-4 dashboard/report/CSV | `phase-06-admin/` |
| TV1-5 routes/newsletter | `phase-01-foundation/` |
| TV1-6 admin catalog/coupon | `phase-03-catalog-inventory/`, `phase-06-admin/` |
| TV1-7 Unit/API/Feature verification | `phase-08-verification/`, `docs/04-testing/` |
| TV1-8 CI/CD + Google Cloud deploy readiness | `phase-08-verification/`, `docs/05-deployment/` |
| TV2-1 enums/schema | `phase-01-foundation/` |
| TV2-2 cart/coupon | `phase-04-cart-checkout-payment/` |
| TV2-3 checkout | `phase-04-cart-checkout-payment/` |
| TV2-4 payment/cancel/stock | `phase-04-cart-checkout-payment/` |
| TV2-5 auth/account | `phase-02-auth-account/` |
| TV2-6 checkout/payment view data | `phase-04-cart-checkout-payment/` |
| TV2-7 Unit/API/Feature tests + RBAC | `phase-02-auth-account/`, `phase-08-verification/`, `docs/04-testing/` |
| TV3-1 evidence storage alignment | `phase-05-orders-returns-reviews/` |
| TV3-2 customer orders/lookup | `phase-05-orders-returns-reviews/` |
| TV3-3 returns/refunds/reviews | `phase-05-orders-returns-reviews/` |
| TV3-4 admin orders/returns/users | `phase-06-admin/` |
| TV3-5 chatbot | `phase-07-chatbot/` |
| TV3-6 Gemini chatbot + Unit/API/Feature tests + RBAC | `phase-05-orders-returns-reviews/`, `phase-06-admin/`, `phase-07-chatbot/`, `phase-08-verification/`, `docs/04-testing/` |

Trong phase README, **giữ phần scope** và nối thêm dated implementation record: file thực sự tạo/sửa, MVC request flow chạy được, route/schema/service contract, verification/evidence, phần còn mở và bước tiếp theo. Template: `PHASE_UPDATE_TEMPLATE.md`.

Sau mỗi TASK, cập nhật tài liệu liên quan trong `docs/01-system-design/`: `backend/README.md` cho MVC/service implementation; `shared/README.md` cho schema/ownership/inter-member contract; `frontend/README.md` nếu URL/field/status/action FE dùng thay đổi. Luôn thêm entry vào `CHANGELOG.md` để thành viên tiếp tục có thể đọc trạng thái mới. Nếu không đổi contract, ghi rõ “không đổi contract”. Cuối cùng cập nhật tracker `docs/features/team-integration/progress/progress-backend.md`.
