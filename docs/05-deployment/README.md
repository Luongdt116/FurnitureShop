# 05 — Deployment

## Local development

`docker compose` tiếp tục là cách chạy local thống nhất cho Laravel, MySQL và các service dev. Không sửa cấu hình dev để giả production. Không đưa `.env`, Gemini key, APP_KEY, DB password hay service-account key vào Git.

## Google Cloud target đề xuất

Target cho đồ án là Cloud Run service + Cloud SQL for MySQL + Artifact Registry + Secret Manager; Cloud Storage giữ ảnh sản phẩm và ảnh bằng chứng đổi trả. Lý do: app đã đóng gói Docker và dùng MVC server-rendered. Nếu nhóm/thầy chốt Compute Engine thay Cloud Run, ghi lại quyết định và thay đổi runbook trước khi viết workflow deploy.

Cloud Run container filesystem là ephemeral, nên không lưu ảnh/file/session bền vững trong container. Dùng Cloud Storage cho media; Cloud SQL cho DB; session/cache phải dùng driver chia sẻ giữa các instance (database hoặc dịch vụ managed đã chốt). Đặt giới hạn kết nối DB theo số instance. Không chạy `php artisan serve` ở production. Dùng image/runtime PHP production riêng, lắng nghe port do Cloud Run cấp, `APP_ENV=production`, `APP_DEBUG=false`, HTTPS/cookie secure và health check.

Gemini API key, `APP_KEY`, DB credentials và webhook/payment secrets lấy từ Secret Manager; workload của app dùng service account quyền tối thiểu. Không copy secrets vào image, GitHub logs, build args, browser hoặc `resources/js`. Ảnh return evidence phải ở bucket private, route Laravel kiểm Policy; ảnh sản phẩm dùng policy public phù hợp nhưng path do app tạo.

Gemini key được tạo/quản lý trong project Google AI Studio đã thống nhất; kiểm tra model được hỗ trợ, quota/rate limit và billing trước khi bật chatbot. App chỉ dùng key server-side qua `x-goog-api-key`; không cần phát Gemini token cho browser. `GEMINI_MODEL`, base URL, timeout và giới hạn output là cấu hình deploy, còn key được inject từ Secret Manager.

## CI/CD

- `ci.yml`: chạy ở pull request/push main, PHP 8.3, Composer validation, Pint, Unit/API/Feature tests trên MySQL `furniture_test`, Vite build, package audits và Docker build. Branch protection yêu cầu check xanh.
- `deploy-gcp.yml`: chỉ deploy commit đã pass CI từ `main`; dùng GitHub Environment approval trước production; build image theo SHA, push Artifact Registry và deploy Cloud Run. GitHub Actions xác thực Google Cloud qua OIDC/Workload Identity Federation; không dùng khóa JSON sống lâu. Thêm `gha-creds-*.json` vào `.gitignore` và `.dockerignore` để credentials do action sinh không bị commit/đóng gói. Không để workflow chạy deploy ở pull request từ fork.
- Migration production chạy một lần theo release bằng bước/job có kiểm soát, không chạy khi mỗi web instance khởi động. Có kế hoạch rollback image/config và xác minh health endpoint sau deploy. `payments:expire-online` dùng Cloud Scheduler gọi Cloud Run Job được xác thực IAM (hoặc phương án scheduler được nhóm ghi rõ); không giả định `schedule:work` chạy bền trên web instance.
- Không tạo Cloud Project/tài nguyên tính phí cho tới khi nhóm được cấp project, quyền và ngân sách. Nếu chưa có quyền deploy, vẫn bàn giao workflow cấu hình bằng placeholder, hướng dẫn setup IAM, screenshot/run evidence của CI và danh sách blockers rõ ràng.

## Quy trình phát hành báo cáo cuối kỳ

1. Mở issue/Task có tiêu chí nghiệm thu và người phụ trách.
2. Làm trên branch riêng, commit nhỏ có thông điệp rõ, mở PR và review.
3. Chờ CI xanh; đính kèm test report và xử lý phản hồi.
4. Merge main; chỉ deploy qua workflow đã duyệt, không deploy thủ công ngoài lịch sử.
5. Kiểm tra URL/health, log, migrations, chatbot Gemini fallback và ảnh đã lưu bền vững; lưu run ID, image SHA, ngày/giờ và kết quả vào progress tracker.

## Tài liệu chính thức tham khảo

- [Cloud Run container contract](https://docs.cloud.google.com/run/docs/container-contract) — filesystem container không bền vững.
- [Cloud SQL for MySQL from Cloud Run](https://docs.cloud.google.com/sql/docs/mysql/connect-run)
- [Workload Identity Federation for deployment pipelines](https://docs.cloud.google.com/iam/docs/workload-identity-federation-with-deployment-pipelines)
- [Gemini API Getting Started](https://ai.google.dev/gemini-api/docs/get-started)
