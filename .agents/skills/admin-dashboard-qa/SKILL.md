---
name: admin-dashboard-qa
description: >-
  Use this skill when inspecting, updating, or verifying the Admin Dashboard
  (/dashboard), AdminDashboardService metrics, role-based dashboard scoping,
  SVG charts, storefront visit analytics hygiene, or shared admin header/sidebar
  multi-viewport responsiveness.
---

# Admin Dashboard QA & Multi-Screen Workflow

Follow this workflow whenever modifying `/dashboard`, `AdminDashboardService`, `TrackStoreVisit`, or shared admin navigation shell templates/CSS.

## 1. Key Files & Architecture
- Dashboard Service: `app/Services/AdminDashboardService.php`
- Dashboard Controller: `SuperAdminController::index()` in `app/Http/Controllers/SuperAdminController.php`
- View & Stylesheet: `resources/views/admin/admin-pages/admin-home.blade.php`, `public/asset/expert-admin/css/admin-dashboard.css`
- Shared Shell & CSS: `resources/views/admin/components/head.blade.php`, `admin-header.blade.php`, `main-menu.blade.php`, `footer.blade.php`, `public/asset/expert-admin/css/ecommerce-admin-responsive.css`
- Analytics Middleware: `app/Http/Middleware/TrackStoreVisit.php`
- Full Reference: [docs/ADMIN_DASHBOARD_WORKFLOW.md](../../../docs/ADMIN_DASHBOARD_WORKFLOW.md)

## 2. Mandatory Invariants
1. Never apply Metro legacy color classes (`.orange`, `.green`, `.purple`, `.red`) to `.db-card`; use `.db-card--*` modifiers so `style.css` `!important` backgrounds never bleed onto KPI cards.
2. Keep financial calculations (revenue, refunds, recovered cost, profit) aligned with `SuperAdminController::salesReports()` and gated behind the `reports` permission.
3. Zero-fill daily chart buckets (`salesTrend`, `trafficTrend`) and exclude non-page paths (`/sitemap.xml`, `/robots.txt`, `/favicon.ico`) in both `TrackStoreVisit` and `AdminDashboardService::popularPages()`.
4. Keep admin shell `.admin-topbar` (`z-index: 40`), `--admin-topbar-h`, `#sidebar-left`, `.breadcrumb`, and mobile `.nav-collapse.in.collapse` (`height: auto !important`) free of collisions across `1440×900`, `768×1024`, and `375×812`.
5. Filter quick actions, KPI drill-downs, and governance panels strictly against `session('admin_permissions', [])`.

## 3. Verification Steps
1. Run unit and feature tests:
   ```powershell
   php vendor/phpunit/phpunit/phpunit tests/Unit/AdminDashboardServiceTest.php tests/Feature/DashboardWorkflowTest.php tests/Feature/DevelopmentModeTest.php
   ```
2. Visually inspect `/dashboard` in Desktop (`1440×900`), Tablet (`768×1024`), and Mobile (`375×812`) with zero horizontal page overflow, accessible contrast (`>= 4.5:1`), working mobile drawer scrolling, and zero console/network errors.
