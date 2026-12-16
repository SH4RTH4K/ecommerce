# Cart Recovery & Abandoned Carts Workflow Guide

This document defines the lifecycle, status transitions, reminder automation, and multi-viewport verification procedure for `/abandoned-carts` and `/recover-cart/{token}`.

---

## 1. End-to-End Cart Recovery Lifecycle

```mermaid
flowchart LR
    C1["Cart / PC Builder Update (ShopController / PcBuilderController)"] -->|"CartRecoveryService::capture()"| A["Status: active"]
    CE["Checkout Attempt / Bounce (CheckoutController::store)"] -->|"CartRecoveryService::captureEmail()"| A
    A -->|"Empty Cart Removed (removeFromCart / updateCart)"| CL["Status: cleared (forgets session key)"]
    A -->|"Idle >= 30m + Email -> Manual / Bulk / cart:send-reminders"| R["Status: reminded (reminder_count++)"]
    A -->|"Shopper opens /recover-cart/TOKEN"| RC["Status: recovered (idempotent while unpaid)"]
    R -->|"Shopper opens /recover-cart/TOKEN"| RC
    RC -->|"Order Placed -> markConverted($request, $orderId)"| CV["Status: converted (linked to order_id)"]
    A -->|"Order Placed -> markConverted($request, $orderId)"| CV
```

---

## 2. Core Components & Architecture

- **Service Layer:** [`app/Services/CartRecoveryService.php`](../app/Services/CartRecoveryService.php) handles session capture, early guest email persistence, conversion marking, single/retry/bulk reminders, idempotent stock-safe recovery restoration, and admin KPI/query hydration.
- **Storefront Endpoints:** [`CartRecoveryController`](../app/Http/Controllers/CartRecoveryController.php), [`ShopController`](../app/Http/Controllers/ShopController.php), [`CheckoutController`](../app/Http/Controllers/CheckoutController.php), and [`PcBuilderController`](../app/Http/Controllers/PcBuilderController.php).
- **Admin Controller:** `abandonedCarts()`, `viewAbandonedCart()`, `updateAbandonedCartEmail()`, `remindAbandonedCart()`, `remindEligibleAbandonedCarts()`, and `deleteAbandonedCart()` in [`SuperAdminController.php`](../app/Http/Controllers/SuperAdminController.php).
- **Scheduled Automation:** [`SendAbandonedCartReminders`](../app/Console/Commands/SendAbandonedCartReminders.php) (`cart:send-reminders --idle=30 --limit=50 --dry-run`) scheduled hourly in [`app/Console/Kernel.php`](../app/Console/Kernel.php).
- **Schema Migration:** [`2026_12_16_100000_enhance_abandoned_carts_tracking.php`](../database/migrations/2026_12_16_100000_enhance_abandoned_carts_tracking.php) adds `order_id`, `converted_at`, and `reminder_count` to `abandoned_carts`.
- **Views & Styling:** [`abandoned-carts.blade.php`](../resources/views/admin/admin-pages/abandoned-carts.blade.php), [`abandoned-cart-details.blade.php`](../resources/views/admin/admin-pages/abandoned-cart-details.blade.php), and [`admin-abandoned-carts.css`](../public/asset/expert-admin/css/admin-abandoned-carts.css).

---

## 3. Mandatory Invariants

1. **Cleared vs. Converted Separation:** Emptying a cart on `/cart` marks the row `cleared` (never `converted`). Only `CheckoutController::store()` upon order commit calls `markConverted()` and pulls `abandoned_cart_id` from the session so subsequent shopping starts a fresh tracking record.
2. **Filter & Count Parity:** `?status=recovered` returns both `recovered` and `converted` rows, matching the `Recovered & converted` KPI count (`recovered`), while `?status=converted` isolates converted orders strictly and `?status=ready` surfaces carts with emails idle `>= 30` minutes.
3. **Cart Details & Pricing Accuracy:** Both queue cards and `/abandoned-carts/{id}` resolve item pricing using `Product::selling_price` (`regular_price` primary when `offer_price` is `NULL` or `>= regular_price`), display live stock counts, customer order history, notification logs, and support attaching/updating recovery emails on active/reminded/recovered carts.
4. **Idempotent Safe Restoration:** `/recover-cart/{token}` accepts `active`, `reminded`, and `recovered` carts across devices (`404` for `converted`, `cleared`, or empty), removes unavailable/out-of-stock SKUs, clamps to available stock, and notifies the shopper if any items were skipped.
5. **Honest Mail & Permission Scoping:** Reminders clearly distinguish `sent`, `not_configured` (no SMTP credentials), `failed` (with error message), and `no email`; retry reminders remain accessible on `reminded`/`recovered` carts; all admin cart-recovery routes (including `/abandoned-carts/{id}`) require the `marketing` permission.
6. **Accessibility & Multi-Viewport Containment:** Uses `<main id="content">`, `<h1>`, explicit `<label for="...">` inputs, `aria-label` values matching visible button labels (`Copy link`, `Details`, `Send reminder`, `Retry reminder`, `Delete`), WCAG AA `>= 4.5:1` contrast, responsive 4-column KPI strip, `>= 8px` spacing, and single-column cards (`>= 44px` mobile controls) with `0px` horizontal clipping at `1440×900`, `768×1024`, and `375×812`.

---

## 4. Verification Commands

```powershell
php vendor/phpunit/phpunit/phpunit tests/Unit/CartRecoveryServiceTest.php tests/Feature/CartRecoveryWorkflowTest.php
php artisan cart:send-reminders --dry-run
```
