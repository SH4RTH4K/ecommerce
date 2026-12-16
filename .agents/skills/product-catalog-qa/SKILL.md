---
name: product-catalog-qa
description: >-
  Use this skill when inspecting, updating, or verifying the Product Management
  workflow (/manage-product, /add-product, /edit-product/{id}, and
  /product-details/{id}), specification/description formatting parity, or
  multi-viewport admin and storefront responsiveness.
---

# Product Catalog QA & Edit Workflow

Follow this workflow whenever modifying product forms, specification/description parsing, admin catalog tables, or storefront product detail pages.

## 1. Key Files & Architecture
- Shared form partial: `resources/views/admin/components/product-form-fields.blade.php`
- Shared form behavior & live spec preview: `public/asset/expert-admin/js/product-form.js`
- Add / Edit wrappers: `resources/views/admin/admin-pages/add-product.blade.php`, `resources/views/admin/admin-pages/edit-product.blade.php`
- Multi-industry fields: `resources/views/admin/components/multi-industry-product-fields.blade.php`
- Specification & HTML helpers: `format_specifications_for_editor()`, `sanitize_product_description_html()`, `product_description_html()` in `app/helpers.php`
- Backend handlers: `addProduct()`, `saveProduct()`, `editProduct()`, `updateProduct()`, `manageProduct()`, `parseSpecifications()` in `app/Http/Controllers/SuperAdminController.php`
- Admin responsive CSS/JS: `public/asset/expert-admin/css/ecommerce-admin-responsive.css`, `public/css/admin-list-filters.css`, `public/asset/expert-admin/js/custom.js`
- Storefront product details & responsive CSS: `resources/views/front-end/pages/product-details.blade.php`, `public/css/ecommerce-home.css`

## 2. Mandatory Invariants
1. Keep Add and Edit form order, `old()` validation restoration, taxonomy filtering, and Product Code preview inputs (`sub_category_id` -> `subcategory_id`, `product_series_id` -> `series_id`) identical via `product-form-fields.blade.php`.
2. Never introduce whitespace around Blade loops rendering `#specifications`—always use `format_specifications_for_editor()` so multiline values keep 4-space continuation indentation.
3. Ensure `updateProduct()` validates and persists `publication_status`, `product_condition`, primary image replacement/removal, and clears `mega-menu-tree`, `storefront-navbar-tree`, and `xml-sitemap` caches.
4. Keep `Product Description` visible and responsive across Desktop (`1440x900`), Tablet (`768x1024`), and Mobile (`375x812`).
5. Reference [the product workflow guide](../../../docs/PRODUCT_MANAGEMENT_WORKFLOW.md) for full details.

## 3. Verification Steps
1. Run PHP syntax and unit/feature regression tests:
   ```powershell
   php vendor/phpunit/phpunit/phpunit tests/Unit/SpecificationParserTest.php tests/Unit/ProductDescriptionHtmlTest.php tests/Feature/ProductEditWorkflowTest.php
   ```
2. If cPanel root assets exist, publish from `public/`:
   ```powershell
   php artisan public-assets:publish --cpanel-root
   ```
3. Visually verify `/manage-product`, `/add-product`, `/edit-product/{id}`, and `/product-details/{id}` across `1440x900`, `768x1024`, and `375x812` viewports with zero horizontal page overflow and zero CSP/404 console errors.
