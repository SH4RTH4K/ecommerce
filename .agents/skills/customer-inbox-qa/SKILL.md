---
name: customer-inbox-qa
description: >-
  Use this skill when inspecting, modifying, or verifying the Customer Inbox
  workflow (/customer-inbox, Product Reviews moderation, Product Questions Q&A,
  Support Requests & replies, CommunityController notifications, or inbox
  multi-viewport UI/accessibility).
---

# Customer Inbox QA & Workflow

Follow this guide whenever modifying customer inbox triage, review/Q&A/support handlers, storefront submission notifications, or shared shell accessibility.

## 1. Key Files & Architecture
- Service: `app/Services/CustomerInboxService.php`
- Admin handlers: `customerInbox()`, `moderateReview()`, `answerQuestion()`, `updateSupportRequest()` in `app/Http/Controllers/SuperAdminController.php`
- Storefront submissions: `app/Http/Controllers/CommunityController.php`
- Migration: `database/migrations/2026_12_16_000000_add_customer_reply_to_support_requests.php`
- View & Styles: `resources/views/admin/admin-pages/customer-inbox.blade.php`, `public/asset/expert-admin/css/admin-customer-inbox.css`
- Shared shell A11y: `resources/views/admin/components/main-menu.blade.php`, `admin-header.blade.php`, `public/asset/expert-admin/css/ecommerce-admin-responsive.css`
- Full Reference: [docs/CUSTOMER_INBOX_WORKFLOW.md](../../../docs/CUSTOMER_INBOX_WORKFLOW.md)

## 2. Mandatory Invariants
1. Keep `admin_note` private for staff; only send `customer_reply` and Q&A `answer` updates to `store_notifications` / email.
2. Preserve active tab, search, status, rating, and pagination across form POSTs via `CustomerInboxService::returnRedirectUrl()`.
3. Render `$errors` and `session('exception')` visibly and bind `<label for="...">` + unique `id` to every input, select, and textarea.
4. Use `leftJoin('product', ...)` so deleted products never hide pending reviews or questions.
5. Keep mobile touch targets `>= 44px` (`ci-btn`), contrast `>= 4.5:1`, semantic `<main>` + `<h1>`, and `0px` horizontal overflow across `1440×900`, `768×1024`, and `375×812`.

## 3. Verification Steps
1. Run PHPUnit tests:
   ```powershell
   php vendor/phpunit/phpunit/phpunit tests/Unit/CustomerInboxServiceTest.php tests/Feature/CustomerInboxWorkflowTest.php
   ```
2. Audit `http://127.0.0.1:8000/customer-inbox` at `1440×900`, `768×1024`, and `375×812` plus Lighthouse Accessibility, verifying `0px` overflow, target sizes, and `color-contrast`.
