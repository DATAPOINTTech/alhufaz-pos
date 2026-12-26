-- Phase 6 upgrade: Product archive toggle (`active` flag).

ALTER TABLE products
  ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER reorder_level,
  ADD KEY idx_products_active_kind (active, product_kind);
