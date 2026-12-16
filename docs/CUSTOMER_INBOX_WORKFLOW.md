# Customer Inbox Workflow & Multi-Screen QA Guide

This document defines the end-to-end workflow, two-way notification behavior, accessibility requirements, and multi-viewport verification checks for `/customer-inbox`.

---

## 1. End-to-End Customer Inbox Lifecycle

```mermaid
flowchart LR
    C1["Storefront Review (POST /products/ID/reviews)"] -->|"CommunityController"| N1["product_reviews + Admin store_notifications"]
    C2["Storefront Q&A (POST /products/ID/questions)"] -->|"CommunityController"| N2["product_questions + Admin store_notifications"]
    C3["Contact Support (POST /support-request)"] -->|"CommunityController"| N3["support_requests + Admin store_notifications"]
    N1 --> I["Admin Customer Inbox (/customer-inbox)"]
    N2 --> I
    N3 --> I
    I -->|"Review Approve / Hide / Delete"| R["Storefront Visibility + Return Filter"]
    I -->|"Q&A Answer / Hide / Republish"| CN["Customer Notification (/notifications + Email)"]
    I -->|"Support Status + Customer Reply + Note"| CN
```

---

## 2. Core Components & Architecture

- **Storefront Entry:** [`CommunityController`](../app/Http/Controllers/CommunityController.php) handles storefront review, question, and support form submissions and dispatches admin `store_notifications` alerts.
- **Service Layer:** [`CustomerInboxService`](../app/Services/CustomerInboxService.php) handles channel tabs (`all`, `support`, `questions`, `reviews`), search (`q`), status/rating filters, `paginate(15)` on single tabs, deleted-product safe `leftJoin('product', ...)`, contextual moderation, customer replies, email/in-app customer notifications, and filter-preserving redirect URLs.
- **Controller Handlers:** `customerInbox()`, `moderateReview()`, `answerQuestion()`, and `updateSupportRequest()` in [`SuperAdminController.php`](../app/Http/Controllers/SuperAdminController.php).
- **Schema Migration:** [`2026_12_16_000000_add_customer_reply_to_support_requests.php`](../database/migrations/2026_12_16_000000_add_customer_reply_to_support_requests.php) adds `customer_reply`, `replied_at`, and `replied_by` to `support_requests` while leaving `admin_note` private.
- **View & Styling:** [`customer-inbox.blade.php`](../resources/views/admin/admin-pages/customer-inbox.blade.php) and [`admin-customer-inbox.css`](../public/asset/expert-admin/css/admin-customer-inbox.css).

---

## 3. Mandatory Invariants

1. **Permission Gating:** All inbox routes (`/customer-inbox`, `/review/{id}/moderate`, `/question/{id}/answer`, `/support/{id}/update`) require the `customers` permission via `EnsureAdminAuthenticated`; Order/Catalog/RMA cross-links remain hidden when the admin lacks `orders`/`catalog`.
2. **Privacy Separation:** Support `admin_note` is internal-only and must never be mailed or copied into customer notifications; only `customer_reply` triggers customer notifications.
3. **Deleted-Product Safety:** Reviews and questions always query via `leftJoin('product', ...)` so items on soft-deleted or removed SKUs remain moderatable instead of disappearing silently.
4. **Filter & Validation Parity:** Every form includes `return_query` + `item_ref`, renders visible `$errors` / `session('exception')` banners, preserves `old()` values strictly on the targeted card, and displays created/answered/replied timestamps.
5. **Accessibility & Multi-Viewport Layout:** Uses semantic `<main id="content">`, `<h1>`, explicit `<label for="...">` bindings on every field, `aria-hidden="true"` on decorative icons, WCAG AA `>= 4.5:1` contrast, and card-based stacking below `980px` with `>= 44px` touch targets on mobile.

---

## 4. Multi-Screen QA Checklist

| Viewport | Dimensions | Verification Checks |
|---|---|---|
| **Desktop** | `1440×900` | 4-column KPI strip, tabs/filter toolbar, 2-column cards (`margin >= 8px` between buttons), zero overflow, collapsed sidebar keeps readable accessible labels. |
| **Tablet** | `768×1024` | Cards collapse cleanly to full-width 1-column stack below `980px` without squeezing text or stacking buttons at `0.65px` spacing; `Store administration` sidebar label does not clip/overflow. |
| **Mobile** | `375×812` | `0px` horizontal page or container overflow; buttons >= `44px` tall (`>= 8px` gap); closed mobile drawer sets `inert` / `aria-hidden`; Lighthouse Accessibility >= `95` with 0 contrast/target-size failures. |
