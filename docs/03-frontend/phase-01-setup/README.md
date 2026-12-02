# Frontend phase 01 — Setup và giao diện dùng chung

## Mục tiêu và công việc

Chốt giao diện nền walnut/champagne để các phase sau dùng lại: storefront/admin layout, header/footer/sidebar, tokens, components, form states, toast/modal, font, hiệu ứng, class/ID và route handoff. Phase này không chứa nghiệp vụ đơn hàng hay tính toán trong JavaScript.

## File hiện có / điểm cần cập nhật

- Layout: `resources/views/layouts/storefront.blade.php`, `resources/views/layouts/admin.blade.php`.
- Partial điều hướng: `resources/views/layouts/partials/storefront-header.blade.php`, `storefront-footer.blade.php`, `admin-sidebar.blade.php`, `admin-topbar.blade.php`, `cart-drawer.blade.php`, `role-banner.blade.php`.
- Components: `resources/views/components/` gồm button, badge, flash, toast, modal, form, pagination, product-card và chatbot.
- Style: `resources/css/app.css`, `tokens.css`, `base.css`, `storefront.css`, `admin.css`, `chatbot.css`.
- Entry behavior: `resources/js/app.js`; chỉ điều khiển tương tác hiển thị/menu/modal/drawer.
- Handoff hiện có: `docs/features/team-integration/route-contracts/route-contract-member-1.md`.

## Luồng MVC thuần

GET đi từ `routes/web.php` qua middleware tới Controller. Controller lấy dữ liệu cần cho layout/partial qua Model hoặc Service, rồi trả Blade layout bằng `view(...)`; layout dùng `@yield`/`@include` để ghép View. Component chỉ nhận props, không tự query database. CSS/JS chỉ trình bày và tương tác; quyền, validation, giá trị và trạng thái do backend quyết định.

## Trạng thái

Phase đã được nhóm bàn giao hoàn tất. Hình ảnh trên browser sau khi BE tích hợp là regression follow-up; nếu có mismatch thì ghi contract bị ảnh hưởng, không tự thiết kế lại theme/layout.
