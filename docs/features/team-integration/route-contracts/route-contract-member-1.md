# Route contract for orders, returns, reviews, admin, and chat

This handoff aligns the assigned feature routes with the storefront/admin shell and existing route names from Member 1. The customer order/return/review and admin order/user routes described below are wired in `routes/web.php`; remaining modules should keep these names and avoid duplicate declarations.

## Member 1 layout handoff

### Layouts and navigation

- Customer pages extend `layouts.storefront`. Main content is yielded inside `#store-main-content`; the layout supplies storefront header/footer, role banner, cart drawer, login/register modals, flash messages, and toast container.
- Admin pages extend `layouts.admin`. Main content is yielded inside `#admin-content`; the shell provides the sidebar, topbar, flash messages, and toast container.
- The account sidebar styling already exists in `resources/css/storefront.css`: `.account-layout`, `.account-sidebar`, `.account-user-card`, `.account-nav-list`, `.account-nav-item`. The customer account link is `orders.index` and the admin sidebar links to `admin.orders.index` and `admin.users.index`.
- Existing navigation IDs include `store-lookup-order-link`, `store-main-header`, `store-main-content`, `admin-sidebar`, `admin-sidebar-menu`, `admin-sidebar-footer`, `admin-nav-orders`, and `admin-nav-users`.
- Order list styling is present in `resources/css/storefront.css` through `.order-tabs-nav`, `.order-tab-btn`, `.order-card`, `.order-card-header`, `.order-meta-info`, `.order-items-body`, `.order-item-row`, `.order-card-footer`, and `.order-actions-wrap`.

### Tokens and shared components

`resources/css/app.css` imports Bootstrap 5.3, Font Awesome 6.4, then the design tokens, base styles, storefront, admin, and chatbot styles. Preserve that order and reuse the existing tokens:

- Walnut: `--primary: #1c1917`, `--primary-light: #2d2621`, `--primary-dark: #12100e`.
- Champagne: `--accent: #c89b53`, `--accent-hover: #b3843b`, `--accent-light: #fbf5e8`.
- Surfaces/text/status: `--bg-canvas`, `--bg-surface`, `--bg-subtle`, `--text-primary`, `--text-secondary`, `--text-muted`, `--status-success`, `--status-warning`, `--status-danger`, `--status-info` and matching `*-bg` variables.
- Fonts: `--font-heading` (Outfit with Playfair Display fallback), `--font-serif` (Playfair Display), `--font-body` (Plus Jakarta Sans).
- Shape/elevation/effects: `--radius-xs/sm/md/lg/full`, `--shadow-sm/md/lg/glass`, `--transition-fast/normal/slow`.

Reusable Blade components include `<x-button>`, `<x-badge>`, `<x-flash-message>`, `<x-toast>`, `<x-modal>`, `<x-form.input>`, `<x-form.select>`, and `<x-form.textarea>`. Continue to use Laravel forms with `@csrf`, server validation, and flashed success/error states. Keep feature root IDs within the agreed prefixes: `orders-`, `tracking-`, `cancel-`, `return-`, `review-`, `chat-`, `admin-order-`, and `admin-user-`.

## Existing shared route names to preserve

Current `routes/web.php` already declares:

| Method | URL | Route name | Current role |
| --- | --- | --- | --- |
| GET | `/orders` | `orders.index` | Authenticated customer order list (`OrderController@index`) |
| GET | `/orders-lookup` | `orders.lookup` | `OrderLookupController@index`; guest order lookup form/result |
| POST | `/orders-lookup` | `orders.lookup.verify` | `OrderLookupController@verify`; verify guest order with `throttle:orders-lookup` |
| GET | `/admin/orders` | `admin.orders.index` | Admin order list |
| GET | `/admin/users` | `admin.users.index` | Admin user list |
| GET | `/product/{slug}` | `product.detail` | Product detail URL used by chatbot cards |

Keep these names and parent URLs. The customer order/return/review routes use `auth` plus the active-user check; admin routes use `auth` plus the database-backed admin middleware. Do not change common route definitions from this feature branch while the route owner is editing them.

## Feature route contract

New actions should follow the current English route path style and preserve existing list names. Customer routes require `auth` (guest order lookup remains a separate agreed feature). Admin routes require `auth` and database-backed admin authorization.

| Method | URL | Route name | Controller action | Purpose |
| --- | --- | --- | --- | --- |
| GET | `/orders-lookup` | `orders.lookup` | `OrderLookupController@index` | Show form; reveal only one exact order stored in a short-lived verified session |
| POST | `/orders-lookup` | `orders.lookup.verify` | `OrderLookupController@verify` | Validate `order_code` + `contact` (phone or email); normalize and compare safely; clear old verified lookup before attempting; generic failure response; 10-minute session on success |
| GET | `/orders/{order}` | `orders.show` | `OrderController@show` | Customer order detail, item price snapshots, address, payment, tracking, status history |
| POST | `/orders/{order}/cancel` | `orders.cancel` | `OrderController@cancel` | Required non-empty customer reason; delegate to `CancellationService` |
| GET | `/orders/{order}/returns` | `orders.returns.index` | `ReturnRequestController@index` | List return requests belonging to the order and customer |
| POST | `/orders/{order}/returns` | `orders.returns.store` | `ReturnRequestController@store` | Create a return/exchange/refund request; multiple requests per order allowed |
| GET | `/orders/{order}/returns/{returnRequest}` | `orders.returns.show` | `ReturnRequestController@show` | Request status, items, evidence, admin response, refund result |
| GET | `/orders/{order}/returns/{returnRequest}/evidence` | `orders.returns.evidence` | `ReturnRequestController@evidence` | Stream private evidence only to the owning customer or an active admin; continue serving legacy paths through the same authorization check |
| POST | `/orders/{order}/items/{orderItem}/reviews` | `reviews.store` | `ReviewController@store` | Review only after validating customer/order/item/product ownership and delivered state |
| GET | `/admin/orders/{order}` | `admin.orders.show` | `Admin\OrderController@show` | Admin order detail and history |
| PATCH | `/admin/orders/{order}/status` | `admin.orders.status` | `Admin\OrderController@updateStatus` | Validate allowed transition; record admin actor in status history |
| PATCH | `/admin/orders/{order}/tracking` | `admin.orders.tracking` | `Admin\OrderController@updateTracking` | Update tracking/carrier fields supported by existing schema |
| POST | `/admin/orders/{order}/cancel` | `admin.orders.cancel` | `Admin\OrderController@cancel` | Required non-empty reason; delegate to `CancellationService` |
| PATCH | `/admin/returns/{returnRequest}` | `admin.returns.update` | `Admin\OrderController@updateReturn` | Advance valid request status and save admin response/refund amount; on inspected → completed, call `ReturnInventoryService` |
| GET | `/admin/users` | `admin.users.index` | `Admin\UserController@index` | Search, filter and paginate users |
| PATCH | `/admin/users/{user}` | `admin.users.update` | `Admin\UserController@update` | Update only database-backed role/status with authorization checks |
| POST | `/chat/webhook` | `chat.webhook` | `ChatController@webhook` | Receive a chat turn and return JSON with optional real product cards/questions |

`orders.index`, `admin.orders.index`, and `admin.users.index` remain the established list route names. Customer/admin list actions now use controllers; do not introduce alternate list route names. The guest lookup route contract was integrated into `routes/web.php` on `Duc_Luong` on 2026-12-11; verify it with `route:list` after merging.

### Guest order lookup details

- The current branch replaces the GET closure with `OrderLookupController@index` and registers POST `/orders-lookup` as `orders.lookup.verify` with `throttle:orders-lookup`. The limiter allows at most 10 attempts/IP/minute and 3 attempts for each IP + normalized order-code/minute.
- POST fields are `order_code` (max 30) and `contact` (phone or email, max 255). Successful verification stores only the matching order ID and a 10-minute expiry in the server session. Every later GET resolves only that ID; a new lookup clears the previous verification. There is no guest cancellation or payment detail access.
- Wrong order code and wrong contact return the same message. The result shows snapshots, status/tracking/history and total; it masks phone/address and omits payment details. Authenticated `/orders` pages remain scoped to `$request->user()->orders()` and use `OrderPolicy` with not-found behavior for other users' orders.

## Chat webhook response

`POST /chat/webhook` returns this JSON structure. `products` and `suggestedQuestions` are optional. Generate every product URL server-side with the existing `product.detail` route, and return a relative same-site URL. The widget persists product cards alongside chat messages.

```json
{
  "response": "Mình tìm được một số sản phẩm phù hợp với phòng khách của bạn.",
  "products": [
    {
      "id": 12,
      "name": "Sofa gỗ sồi",
      "imageUrl": "/storage/products/sofa.jpg",
      "price": 12500000,
      "compareAtPrice": 14900000,
      "slug": "sofa-go-soi",
      "url": "/product/sofa-go-soi"
    }
  ],
  "suggestedQuestions": ["Có màu khác không?", "Kích thước sản phẩm là bao nhiêu?"]
}
```

## Service and database contracts

- Customer/admin cancellation validates a required reason and calls `App\Services\CancellationService::cancel(Order $order, string $reason, ?User $actor, string $actorType)`. The service owns cancellation eligibility, payment state, status history, and idempotent restocking for stock previously deducted by the order. Controllers must not adjust stock themselves. `payments:expire-online` runs every minute through the Compose `scheduler` service and records `Quá thời gian thanh toán` with actor `system`.
- Orders use existing `orders`, `order_items`, `payments`, and `order_status_histories`. Display only `preparing`, `awaiting_shipment`, `shipping`, `delivered`, and `cancelled` as the agreed labels. Never advance a cancelled order or invent a status.
- Returns/reviews use existing `return_requests`, `return_request_items`, and `reviews`. Keep multiple requests per order; do not add a unique constraint on `return_requests.order_id`. Active return quantities reserve the remaining purchased quantity until rejected/cancelled. Stock is unchanged on request, approval, receipt, and inspection. After inspection passes, the `inspected` → `completed` transition calls `App\Services\ReturnInventoryService::restockInspectedReturn()` inside the same database transaction; it adds accepted quantities to product stock and records an `in` / `return_restocked` movement. The unique `product_stock_movements.return_request_item_id` key makes retries idempotent while preserving the existing order-item movement unique key.
- Admin order transitions are `preparing` → `awaiting_shipment` → `shipping` → `delivered`; cancellation is a separate `CancellationService` operation. `delivered` and `cancelled` are terminal. Return request transitions are `requested` → `approved` → `received` → `inspected` → `completed`, with rejection allowed before completion.
- Review validation locks the order and item, and requires the same authenticated user, delivered order, product, and order item to be linked. A duplicate review returns validation feedback. Return evidence is stored in the private local disk; only the owner/admin route can stream it. Existing `return_requests` and `return_request_items` are sufficient; multiple requests per order remain supported.
- `POST /chat/webhook` is handled by `ChatController` and `ChatbotService`. It reads active products and stock from the database, creates product detail URLs with `route('product.detail', ..., false)`, and never uses the echo mock as a real responder. Current code is rule-based and has no AI provider; the 2026-12-09 target change requires Gemini server-side before the chatbot task is marked complete. Conversations/messages use the existing tables; additive migration `2026_11_26_000003_add_metadata_to_chat_messages` stores product cards and suggested questions as JSON metadata. The widget also persists messages/cards and its stable conversation ID in localStorage. Product links/images are accepted only when same-origin.
- `orders.payment_expires_at` is the authoritative payment deadline used by checkout, callbacks, and the expiry command. New online `Payment` records mirror that timestamp in `payments.payment_expires_at` for payment-level display/integration. The UI never cancels expired payments itself.
- Migration `2026_11_25_000002_add_payment_expiry_and_system_cancellation` adds the order-level deadline and system cancellation actor. Migration `2026_11_26_000001_add_payment_expiry_and_system_cancellation_actor` adds the payment-level mirror and backfills existing pending online payments from their creation time; it retains a redundant `cancelled_by` enum alteration for migration compatibility.

## Handoff status

The shared storefront/admin layouts, design tokens, sidebar, common Blade components, and baseline route names are present in the project. The customer order/return/review and admin order/user routes use the agreed route names. Completed returns restock through `ReturnInventoryService` after inspection; cancellation restocking is handled idempotently by `CancellationService`.


## Gemini chatbot form request/response contract (2026-12-09)

The widget submits to the existing `POST /chat/webhook`; TV3 owns the request change and sends the updated contract to TV1 before changing route registration. Keep CSRF, throttle and same-origin behavior.

```json
{
  "sessionId": "UUID",
  "message": "Tìm thêm lựa chọn màu sáng",
  "context": { "url": "/catalog" },
  "preferences": {
    "room_type": "living_room",
    "product_type": "sofa",
    "budget_min": 5000000,
    "budget_max": 20000000,
    "material": "gỗ tự nhiên",
    "color": "nâu",
    "style": "hiện đại",
    "dimensions": "phòng nhỏ",
    "notes": "dễ vệ sinh"
  }
}
```

`message` may be omitted/empty only when `preferences` contains a valid product request. Validate budget ordering, field sizes and allowed values. Gemini receives only a bounded candidate list queried from active products; output must be parsed as JSON containing response text, candidate IDs and optional suggested questions. The server drops IDs outside the candidate list and creates product cards (`id`, `name`, `imageUrl`, `price`, `compareAtPrice`, `slug`, same-origin `url`, safe attributes) from current DB data. Gemini must never be trusted for price, stock, image or URL. Use Laravel `Http::fake()` in CI and never expose the API key to the widget.

### Gemini credentials and request setup

Store `GEMINI_API_KEY`, configurable `GEMINI_MODEL`, `GEMINI_BASE_URL` (default `https://generativelanguage.googleapis.com/v1beta`) and bounded token/timeout settings in Laravel config via `config/services.php`. Local secrets belong only in ignored `.env`; `.env.example` has empty placeholders. Production reads the key from Secret Manager. Call `POST {base_url}/interactions` server-side with `x-goog-api-key`, `system_instruction`, JSON `response_format` and `store: false`; do not use this key as a customer Bearer token. The browser sends only the app's existing session/CSRF credentials to `/chat/webhook`. The team must verify the selected model, API enablement, project quota/rate limits and billing before enabling the feature. Never log the key, raw prompt, PII or conversation text; log only safe status/latency/error codes and token usage metadata when available. Chat history/cards are persisted in localStorage and the existing `chat_messages.metadata`; no migration is needed on this branch.

## Admin catalog, categories, and coupons contract (2026-12-10 — TV1 TASK 6)

All Admin Catalog & Coupon endpoints run under `middleware(['auth', 'active', 'admin'])`, dedicated Policies (`CategoryPolicy`, `ProductPolicy`, `CouponPolicy`), FormRequests, and `throttle:admin-write` on state-changing routes:

| Method | URL | Route name | Controller action | Purpose |
| --- | --- | --- | --- | --- |
| GET | `/admin/categories` | `admin.categories.index` | `Admin\CategoryController@index` | Paginated (15) category management |
| POST | `/admin/categories` | `admin.categories.store` | `Admin\CategoryController@store` | Create category, unique slug, flush `CacheKeys::storefrontKeys()` |
| GET | `/admin/categories/{category}/edit` | `admin.categories.edit` | `Admin\CategoryController@edit` | Edit category form |
| PUT | `/admin/categories/{category}` | `admin.categories.update` | `Admin\CategoryController@update` | Update category, flush storefront cache |
| DELETE | `/admin/categories/{category}` | `admin.categories.destroy` | `Admin\CategoryController@destroy` | Soft-delete empty category; reject when products exist |
| GET | `/admin/products` | `admin.products.index` | `Admin\ProductController@index` | Paginated (15) product list & filters |
| GET | `/admin/products/create` | `admin.products.create` | `Admin\ProductController@create` | Create product form |
| POST | `/admin/products` | `admin.products.store` | `Admin\ProductController@store` | Create product, multi-image upload (`jpg,jpeg,png,webp`, no SVG, GD EXIF strip), stock movement |
| GET | `/admin/products/{product}/edit` | `admin.products.edit` | `Admin\ProductController@edit` | Edit product & gallery |
| PUT | `/admin/products/{product}` | `admin.products.update` | `Admin\ProductController@update` | Update product, post-commit image cleanup, stock adjustment |
| DELETE | `/admin/products/{product}` | `admin.products.destroy` | `Admin\ProductController@destroy` | Deactivate (`is_active = false`) if ordered; soft-delete otherwise |
| GET | `/admin/vouchers` | `admin.vouchers.index` | `Admin\VoucherController@index` | Paginated (15) coupon list (`coupons` table) |
| POST | `/admin/vouchers` | `admin.vouchers.store` | `Admin\VoucherController@store` | Create uppercase unique coupon |
| GET | `/admin/vouchers/{voucher}/edit` | `admin.vouchers.edit` | `Admin\VoucherController@edit` | Edit coupon form |
| PUT | `/admin/vouchers/{voucher}` | `admin.vouchers.update` | `Admin\VoucherController@update` | Update coupon under row lock |
| DELETE | `/admin/vouchers/{voucher}` | `admin.vouchers.destroy` | `Admin\VoucherController@destroy` | Deactivate & soft-delete coupon |

### Shared service contracts for TV2

- **`App\Services\CouponService`:**
  - `validateAndCalculate(string $code, float|int|string $subtotal, ?Carbon $at = null): array` — verifies `is_active`, `starts_at`, `ends_at`, `usage_limit`, `min_order_amount` and returns `['coupon', 'coupon_id', 'code', 'discount_type', 'discount_value', 'discount_amount', 'final_subtotal']`.
  - `redeemInTransaction(string|int $couponCodeOrId, float|int|string $subtotal, ?Carbon $at = null): array` — locks the `coupons` row with `lockForUpdate()`, re-verifies quota, increments `used_count`, and returns the calculated discount array.
- **Stock adjustment bridge (`AdminCatalogService::adjustProductStockInTransaction`):** delegates automatically to `App\Services\StockService::adjustByAdmin(...)` once TV2 merges `StockService`; until then, locks `products` via `lockForUpdate()` inside the transaction and writes an `admin_adjustment` (`in`/`out`) record to `product_stock_movements`.
