# Release Notes — USMAN AGRO PROCESSING POS (`alhufaz-pos`)

**Date:** 2026-12-26  
**Scope:** End-to-End Agro-ERP Backend Integration, Procurement GRN & Payables, POS Khata & Returns, Admin Recovery Security, Administration UX Redesign, and Server-Side Licensing.

---

## Executive Summary (Before vs. Now & Why)

| Area | Before | Now | Why Implemented |
| :--- | :--- | :--- | :--- |
| **Agro-Operations & Overview** | Overview, Purchase, Milling, Quality Control, Packaging, Inventory, and Dispatch were browser-only demo screens (`operations.js`) whose changes disappeared on reload. | All modules are backed by MySQL tables (`stock_movements`, `purchase_orders`, `processing_batches`, `quality_inspections`, `packaging_runs`, `dispatches`) with live Overview KPIs and 7-day trends. | Eliminates non-persistent demo data so every raw material purchase, milling run, QC check, packaging run, and sale updates real stock and metrics. |
| **Raw Material Procurement** | Basic PO table with no prices or payables shown, no Cancel action, and 1-click receive with no weight variance or payment entry. | Weighbridge **GRN (Goods Receipt)** modal (actual received weight, moisture %, slip ref), **Maund (40 kg) / KG / Ton** unit support, live PO cost & balance columns, **Pay supplier**, **Cancel PO**, and supplier management + payable tracking. | Supports real *kanta* weight variances, local Maund pricing, supplier *Khata* balances, and automatic cash/bank ledger entries. |
| **POS, Customers & Returns** | Checkout only supported Walk-in or "+ Add customer", had a JS scoping bug (`selectPaymentAccount`) and cash-change `max` cap in payment collection, and had no return/refund workflow. | Fixed checkout/payment bugs, added returning customer selection with live **Khata** statement modal, sales search/status filters, and full/partial **Sale Returns** restoring stock and posting account refunds. | Prevents runtime checkout errors, supports credit customers transparently, and keeps inventory and cash/bank balances accurate when items are returned. |
| **Administration Tab** | 7 long stacked cards in one grid, fixed-height product list with no search or archive, no live account balances or editing, no receipt preview, and low-contrast dark-mode borders/labels. | Organized into 4 sub-tabs (**Catalog**, **Staff & Security**, **Accounts & Printer**, **License & Plan**); added product search/type/archive filters + profit margin %, live account balances + edit, store language/theme defaults, live 58/80 mm receipt preview + test print, and dark-mode contrast fixes. | Makes daily product and account administration fast and readable without clutter or losing historical sales data when archiving items. |
| **Admin Setup & Lockout Prevention** | First-time Admin setup permanently locked with no password recovery, no password-change UI, and no backup Admin creation. | First setup generates a one-time **Emergency Recovery Code**; added a rate-limited login recovery flow (auto-rotating codes), in-app password change & backup Admin management, and a CLI-only server fallback (`bin/reset_admin.php`, web-blocked via `.htaccess`). | Keeps setup locked against unauthorized visitors while ensuring business owners are never permanently locked out. |
| **Licensing & Security** | Plan tier restrictions (`Standard` / `Pro` / `Enterprise`) were enforced only in frontend JS, and license keys were exposed in unauthenticated `auth_status.php` responses. | Enforced module access server-side in PHP (`pos_require_module`), redacted license keys/UIDs when unauthenticated or signed in as `Sales`, and removed unsafe `innerHTML` rendering in license UI. | Prevents bypassing subscription tiers via direct API calls and protects sensitive installation keys. |

---

## Database Migrations Included

For existing installations, apply the new files in `public_html/migrations/` in chronological order (fresh installs can use the updated `public_html/install.sql` directly):

1. `20261226_phase1_returns_ledger.sql` — `products` kind/location/reorder fields, `stock_movements`, `sale_returns`, `sale_return_items`, and `sales.returned_amount`.
2. `20261226_phase2_procurement_inventory.sql` — `suppliers`, `purchase_orders`, and starter raw material rows.
3. `20261226_phase3_processing_qc_packaging.sql` — `processing_batches`, `quality_inspections`, `packaging_runs`, and `dispatches`.
4. `20261226_phase5_admin_recovery.sql` — `users.recovery_code_hash` for one-time admin emergency recovery.
5. `20261226_phase6_admin_polish.sql` — `products.active` archive flag and index.
6. `20261226_phase7_procurement_grn.sql` — `purchase_orders` weighbridge GRN columns, `maund` unit support, and `supplier_payments`.

---

## Verification Summary

- **Syntax Checks:** `php -l` passed across all PHP files in `public_html/`, and `node --check` passed across `i18n.js`, `license-portal.js`, `operations.js`, and `pos.js`.
- **Database Checks:** Verified clean import of `public_html/install.sql` and incremental execution of all new migration scripts against MySQL.
- **Integration Tests:** Verified auth/CSRF/licensing enforcement, customer Khata & sale returns, PO → Milling → QC hold/pass → Packaging → Inventory → Dispatch workflows, admin recovery code rotation & backup admins, CLI-only `bin/reset_admin.php` execution, product archiving, live account balances, and Maund/weighbridge GRN procurement flows.
