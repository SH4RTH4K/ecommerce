---
name: cart-recovery-qa
description: >-
  Use this skill when inspecting, updating, or verifying Cart Recovery
  (/abandoned-carts, /recover-cart/{token}, CartRecoveryService,
  cart:send-reminders command, checkout conversion capture, or multi-viewport
  UI/accessibility).
---

# Cart Recovery QA & Workflow

Follow this workflow whenever modifying cart capture, recovery tokens, abandoned cart reminders, or `/abandoned-carts` UI.

## 1. Key Files & Architecture
- Service: `app/Services/CartRecoveryService.php`
- Controllers: `CartRecoveryController.php`, `ShopController.php`, `CheckoutController.php`, `PcBuilderController.php`, `SuperAdminController.php`
- Console Command & Schedule: `app/Console/Commands/SendAbandonedCartReminders.php`, `app/Console/Kernel.php`
- Migration: `database/migrations/2026_12_16_100000_enhance_abandoned_carts_tracking.php`
- Views & Styles: `resources/views/admin/admin-pages/abandoned-carts.blade.php`, `abandoned-cart-details.blade.php`, `public/asset/expert-admin/css/admin-abandoned-carts.css`
- Full Reference: [docs/CART_RECOVERY_WORKFLOW.md](../../../docs/CART_RECOVERY_WORKFLOW.md)

## 2. Mandatory Invariants
1. Never mark manual cart removal (`removeFromCart` / zero qty) as `converted` — mark `cleared`. Reserve `converted` strictly for `CartRecoveryService::markConverted($request, $orderId)` and pull `abandoned_cart_id` from the session.
2. Always resolve item selling prices via `Product::selling_price` (`regular_price` fallback when `offer_price` is null or >= `regular_price`) so non-discounted items never show `৳0`.
3. Keep `PC Builder` (`PcBuilderController::addToCart()`) and early guest checkout attempts (`CheckoutController::store()`) wired to `CartRecoveryService`.
4. Ensure `/abandoned-carts?status=recovered` includes both `recovered` and `converted` rows to match the KPI count, keep `/abandoned-carts/{id}` Details view + attach-email form gated by `marketing`, and allow retry reminders cleanly.
5. Keep `/recover-cart/{token}` idempotent across `active`, `reminded`, and `recovered` while skipping deleted/out-of-stock SKUs cleanly.
6. Verify `/abandoned-carts` and `/abandoned-carts/{id}` at `1440×900`, `768×1024`, and `375×812` have `0px` horizontal overflow, `>= 8px` gaps, `>= 44px` mobile controls, `aria-label`s matching visible button text (`Copy link`, `Details`), and Lighthouse Accessibility `100`.

## 3. Verification Steps
1. Run unit and feature tests:
   ```powershell
   php vendor/phpunit/phpunit/phpunit tests/Unit/CartRecoveryServiceTest.php tests/Feature/CartRecoveryWorkflowTest.php
   ```
2. Audit `http://127.0.0.1:8000/abandoned-carts?status=active` and `?status=recovered` across Desktop (`1440×900`), Tablet (`768×1024`), and Mobile (`375×812`) plus Lighthouse snapshot checks.
