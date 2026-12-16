# Product Management Workflow & Multi-Screen QA Guide

This document defines the canonical end-to-end product catalog workflow, formatting rules, and multi-viewport verification procedure for administrators and developers.

---

## 1. End-to-End Catalog Lifecycle

```mermaid
flowchart LR
    M["Manage Products (/manage-product)"] -->|"Add Product"| A["Add Product (/add-product)"]
    M -->|"CSV / Source Import"| I["Import & Sync"]
    A -->|"POST /save-product"| D["Database + Cache Invalidation"]
    I --> D
    M -->|"Edit Action"| E["Edit Product (/edit-product/ID)"]
    E -->|"POST /update-product"| D
    D -->|"Update & Continue Editing"| E
    D -->|"Update / View on Storefront"| S["Product Details (/product-details/ID)"]
```

### Canonical Field Order (Add & Edit Parity)
Both `Add Product` (`/add-product`) and `Edit Product` (`/edit-product/{id}`) share the unified partial [`resources/views/admin/components/product-form-fields.blade.php`](../resources/views/admin/components/product-form-fields.blade.php) and [`public/asset/expert-admin/js/product-form.js`](../public/asset/expert-admin/js/product-form.js):

1. Product ID, Company, Branch, Product Code (+ Code Change Reason on Edit when allowed), Product Code Preview, Barcode
2. **Taxonomy (exact order):** `Product Category` -> `Sub Category` (filtered by Category) -> `Brand` -> `Collection / Product Line` (filtered by Brand)
3. Product Model, Product Name, Short Description, Category Attributes
4. Key Features, Specifications (with template loader, table paste converter, and live table preview), Product Description (rich editor)
5. Regular Price, Offer Price, Purchase Price, Homepage Sections, Product Visibility (`publication_status`), Product Condition (`product_condition`), Stock Quantity
6. Multi-industry profile fields, Variants, Batch/Lot traceability, Warranty, Primary Image (+ Remove toggle on Edit), Gallery Images, SEO Title & Description

---

## 2. Formatting & Round-Trip Contract

### Specifications (`specifications`)
- **Storage:** JSON object (`{"Section": {"Label": "Value"}}` or flat `{"Label": "Value"}`) parsed by `SuperAdminController::parseSpecifications()`.
- **Editor Serialization:** Formatted via `format_specifications_for_editor()` in [`app/helpers.php`](../app/helpers.php):
  - Sections begin flush-left as `[Section Name]` separated by one blank line (`\n\n`).
  - Rows are formatted as `Label: Value`.
  - Multiline continuation lines are indented with **4 spaces** (`    line`) so lines containing `:` or Title Case words are preserved inside the same row on re-save.
  - **No leading spaces** before `[Section]` and **no trailing blank lines**.
- **Interactive Tools:** Admins can paste HTML tables directly (`LucentSpecificationPaste`) or click **Preview table** before saving.

### Key Features (`key_features`)
- One bullet per line in the textarea; stored as a JSON array via `parseList()` and rendered as `<ul><li>` on `/product-details/{id}`.

### Product Description (`product_description`)
- Uses CLEditor (`width: '100%'`, `height: 300`, `docType: '<!DOCTYPE html>'`) on all screen sizes (visible on mobile, tablet, and desktop).
- Saved through `sanitize_product_description_html()` and rendered via `product_description_html()` in [`app/helpers.php`](../app/helpers.php).

---

## 3. Multi-Screen QA Checklist

Verify `/manage-product`, `/add-product`, `/edit-product/{id}`, and `/product-details/{id}` across all three viewports after catalog or UI changes:

| Viewport | Dimensions | Key Checks |
| --- | --- | --- |
| **Desktop** | `1440x900` | Zero horizontal page overflow (`scrollWidth <= innerWidth`); `/manage-product` Actions column inside `.box`; CLEditor and wide inputs fit cleanly. |
| **Tablet** | `768x1024` | Sidebar stays `228px` (or `72px` when collapsed) without text collision behind `#content`; Product Code Preview, CLEditor, and multi-industry cards stay inside `.box`; storefront header `PC Builder` CTA keeps label visible. |
| **Mobile** | `375x812` | Form labels stack above `100%`-width controls (`margin-left: 0`); `Product Description` editor is visible and usable; variant/lot rows stack cleanly; `/manage-product` Product Name remains readable inside `.admin-table-responsive`; zero CSP or `@2x` 404 errors. |

---

## 4. Automated Verification Commands

Run unit & product workflow tests before pushing or deploying:

```powershell
php vendor/phpunit/phpunit/phpunit tests/Unit/SpecificationParserTest.php tests/Unit/ProductDescriptionHtmlTest.php tests/Feature/ProductEditWorkflowTest.php
```

If deploying to cPanel root (`asset/`, `css/`, `js/` outside `public/`), publish updated assets first:

```powershell
php artisan public-assets:publish --cpanel-root
```
