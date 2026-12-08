# FurnitureShop project docs

Thư mục này sắp xếp tài liệu theo vòng đời dự án và tách tài liệu phối hợp nhóm khỏi tài liệu từng giai đoạn. Theo xác nhận của nhóm ngày 2026-12-02, **Frontend đã bàn giao và nhóm bắt đầu Backend**. Mã nguồn vẫn có các phần triển khai từ công việc trước; luôn đối chiếu tracker và code thực tế thay vì suy ra trạng thái từ tên phase.

## Bản đồ tài liệu

| Thư mục | Dùng để lưu |
| --- | --- |
| `00-project-init/` | Phạm vi dự án, hướng dẫn khởi tạo và tài liệu cũ đã được thay thế. |
| `01-system-design/` | Đối chiếu kiến trúc và hợp đồng thiết kế backend, frontend, dùng chung. |
| `02-backend/` | Prompt và tài liệu backend, phân theo giai đoạn triển khai. |
| `03-frontend/` | Prompt và tài liệu giao diện; tài liệu hiện tại nằm trong `phase-01-setup/`. |
| `04-testing/` | Kế hoạch kiểm thử, checklist và kết quả kiểm thử. |
| `05-deployment/` | Docker, môi trường chạy, triển khai và vận hành. |
| `features/` | Tài liệu tính năng xuyên giai đoạn và hợp đồng phối hợp giữa thành viên. |

## Tài liệu đang dùng

- Frontend: `03-frontend/phase-01-setup/PROMPT_FE_FURNITURESHOP.docx`
- Tiến độ các phase FE: `03-frontend/progress-frontend.md`
- Backend: `02-backend/phase-00-planning/PROMPT_BE_FURNITURESHOP_V3.docx`
- Rà soát tương thích: `01-system-design/shared/review-prompt-mvc-3-thanh-vien.md`
- Thiết kế FE/BE và nhật ký quyết định: `01-system-design/`
- Route contract và tiến độ nhóm: `features/team-integration/`

## Quy ước

- Dùng một prompt có version làm nguồn giao việc hiện hành; lịch sử thay đổi có trong Git. Nếu lưu bản cũ, đánh dấu archive rõ ràng và không giao việc từ bản đó.
- Thay đổi route chung phải cập nhật route contract và giao TV1 ghép vào `routes/web.php`.
- Tài liệu đã lỗi thời phải chuyển vào `00-project-init/legacy/` và ghi rõ tài liệu thay thế.
- Chỉ tạo thư mục tính năng khi có tài liệu thật; không tạo sẵn các nhóm tính năng chưa thuộc FurnitureShop.
