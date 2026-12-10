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

## Hiện trạng bàn giao CI/CD & Cloud Run Readiness (2026-12-10 — TV1 TASK 8)

- **Files đã bàn giao trong repository:**
  - `.github/workflows/ci.yml`: kiểm tra tự động trên `push` & `pull_request` gồm `composer validate`, `composer install`, `composer audit`, Laravel Pint, `npm ci`, `npm audit --audit-level=high`, `npm run build`, migrations & `php artisan test` trên MySQL 8.0 `furniture_test`, cộng job `docker-production-build` build và smoke-test `Dockerfile.production` (xác minh không đóng gói `.env`).
  - `Dockerfile.production` + `docker/cloudrun-entrypoint.sh` + `.dockerignore` + `.gitignore` (`gha-creds-*.json`): multi-stage build (`composer:2` → `node:22-alpine` → `php:8.3-apache` + OPcache), lắng nghe cổng `${PORT:-8080}` theo Cloud Run container contract, không chạy `php artisan serve` và không chạy migration khi web instance khởi động.
  - `.github/workflows/deploy-gcp.yml`: kích hoạt qua `workflow_run` sau khi `CI` xanh trên `main` (hoặc `workflow_dispatch` trên `main`), yêu cầu duyệt GitHub Environment `production`, xác thực OIDC qua `google-github-actions/auth@v2` (`GCP_WIF_PROVIDER`, `GCP_DEPLOY_SA`), push image gắn thẻ `COMMIT_SHA` lên Artifact Registry, chạy Cloud Run Job `furnitureshop-migrate` một lần theo release, cập nhật Cloud Run service nối Cloud SQL + Secret Manager (`APP_KEY`, `DB_PASSWORD`, `GEMINI_API_KEY`, `PAYMENT_CALLBACK_SECRET`) và kiểm tra `/up`.
- **Checklist kích hoạt khi được cấp Google Cloud Project & Ngân sách:**
  1. Khởi tạo Workload Identity Pool/Provider tin cậy repo `Luongdt116/FurnitureShop` (chỉ nhánh `refs/heads/main`) và cấp quyền tối thiểu cho `GCP_DEPLOY_SA` cùng `GCP_RUNTIME_SA`.
  2. Điền các biến GitHub Environment `production` (`GCP_PROJECT_ID`, `GCP_REGION`, `GCP_WIF_PROVIDER`, `GCP_DEPLOY_SA`, `GCP_ARTIFACT_REPO`, `GCP_CLOUD_RUN_SERVICE`, `GCP_MIGRATE_JOB`, `GCP_CLOUDSQL_INSTANCE`, `GCP_STORAGE_BUCKET`, `GCP_RUNTIME_SA`).
  3. Tạo Cloud Scheduler gọi Cloud Run Job cho lệnh `php artisan payments:expire-online` mỗi phút qua xác thực IAM.
  4. **Rollback:** chuyển lại lưu lượng Cloud Run về revision SHA ổn định liền trước (`gcloud run services update-traffic furnitureshop-web --to-revisions=<PREVIOUS_REVISION>=100`).
