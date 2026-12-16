# Admin Dashboard Workflow & Multi-Screen QA Guide

This document defines the canonical workflow, permission model, KPI accounting rules, and multi-viewport verification procedure for the administrator dashboard (`/dashboard`).

---

## 1. End-to-End Dashboard Workflow

```mermaid
flowchart LR
    A["Admin Login (/admin/login)"] -->|"EnsureAdminAuthenticated"| P["Resolve Role Permissions"]
    P -->|"GET /dashboard?period=today|7d|30d|month"| S["AdminDashboardService::build()"]
    S -->|"Period & Zero-Filled Series"| V["admin-home.blade.php + admin-dashboard.css"]
    V -->|"reports"| R["Sales & Profit Reports (/sales-reports)"]
    V -->|"orders / settings"| O["Orders, Manual Payments & Returns"]
    V -->|"inventory / catalog"| I["Low Stock, Purchasing & Lot Expiry"]
    V -->|"customers / marketing"| C["Customer Inbox, RMA Claims & Cart Recovery"]
    V -->|"settings / staff"| G["System Health, Monitor & Staff Audit Log"]
```

---

## 2. Core Components & Architecture

- **Controller Entry:** `SuperAdminController::index()` in [`app/Http/Controllers/SuperAdminController.php`](../app/Http/Controllers/SuperAdminController.php) delegates strictly to `AdminDashboardService`.
- **Service Layer:** [`app/Services/AdminDashboardService.php`](../app/Services/AdminDashboardService.php) resolves time periods (`today`, `7d`, `30d`, `month`), computes role-scoped metrics, zero-fills daily SVG series, prioritizes operational queues, and checks table/column availability safely.
- **Traffic Hygiene:** [`app/Http/Middleware/TrackStoreVisit.php`](../app/Http/Middleware/TrackStoreVisit.php) skips crawler/utility endpoints (`sitemap.xml`, `robots.txt`, `favicon*`, `*.xml`), and `AdminDashboardService::popularPages()` filters them out of top storefront pages.
- **View & Styling:** [`resources/views/admin/admin-pages/admin-home.blade.php`](../resources/views/admin/admin-pages/admin-home.blade.php) loads dedicated stylesheet [`public/asset/expert-admin/css/admin-dashboard.css`](../public/asset/expert-admin/css/admin-dashboard.css) via `@stack('admin_styles')` in [`resources/views/admin/components/head.blade.php`](../resources/views/admin/components/head.blade.php).
- **Shared Admin Shell:** [`admin-header.blade.php`](../resources/views/admin/components/admin-header.blade.php), [`main-menu.blade.php`](../resources/views/admin/components/main-menu.blade.php), [`footer.blade.php`](../resources/views/admin/components/footer.blade.php), and [`ecommerce-admin-responsive.css`](../public/asset/expert-admin/css/ecommerce-admin-responsive.css).

---

## 3. Mandatory Business & UI Invariants

1. **Zero Metro CSS Bleed:** Dashboard KPI cards use `.db-card--teal`, `.db-card--emerald`, `.db-card--amber`, `.db-card--violet`, `.db-card--blue`, and `.db-card--rose`. Never apply global Metro classes (`.orange`, `.green`, `.purple`, `.red`) to `.db-card`, as `style.css` forces opaque backgrounds with `!important`.
2. **Refund-Aware Financial Math Parity:** Net revenue (`subtotal - discount - completed refunds`) and net profit (`order_items.profit - discounts - completed refunds + restored inventory cost`) must match `SuperAdminController::salesReports()`.
3. **Strict Role Scoping:** Data, queues, and quick actions must respect `session('admin_permissions', [])`:
   - `reports`: Revenue, Profit, Margin, Net sales trend chart, and Sales/Profit columns on Top Products.
   - `orders`: Orders KPI, Order Pipeline, Pending Payments callout, Recent Orders, Returns queue.
   - `inventory` / `catalog`: Low & Out-of-Stock SKU card & watchlist table, Purchasing queue, Lot Expiry alerts.
   - `customers`: Customer inbox (`support_requests` + pending `product_reviews` / `product_questions`), `service_claims`, `stock_alerts`.
   - `marketing`: Abandoned carts recovery value & count, active coupons/campaigns.
   - `settings` / `staff`: System Health, Backups, Errors & Security panel, Recent Staff Activity log.
4. **CSP-Safe Zero-CDN Charts:** All charts render cleanly with server-side zero-filled data inside pure inline `<svg>` elements.
5. **Accessible Typography & Responsive Tables:** Keep body/table cells `>= 12px`, uppercase table headers `>= 11px`, contrast `>= 4.5:1`, and wrap all tables in `.db-table-wrap`.

---

## 4. Multi-Screen QA Checklist

Verify `http://127.0.0.1:8000/dashboard` after dashboard or admin shell edits across all three viewports:

| Viewport | Dimensions | Key Checks |
|---|---|---|
| **Desktop** | `1440×900` | 4-column KPI grid, side-by-side SVG charts, sidebar expanded & collapsed modes align cleanly without overlap or horizontal overflow (`scrollWidth <= innerWidth`), zero DevTools issues or console errors. |
| **Tablet** | `768×1024` | Top navbar fits cleanly without being buried behind `#sidebar-left`; `.breadcrumb` aligns flush (`0px` overflow); KPI grid switches to 2 columns; charts stack smoothly. |
| **Mobile** | `375×812` | High-contrast white `.btn-navbar` icon toggles full height scrollable menu drawer (`overflow: visible`, zero clipped links); `#content` has zero vertical `-10px` collision; mobile quick alerts strip appears in drawer; all tables scroll inside `.db-table-wrap` cleanly. |

---

## 5. Verification Commands

```powershell
# Syntax + Unit + Dashboard Feature Tests
php vendor/phpunit/phpunit/phpunit tests/Unit/AdminDashboardServiceTest.php tests/Feature/DashboardWorkflowTest.php tests/Feature/DevelopmentModeTest.php
```
