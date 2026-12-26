-- Phase 2 upgrade: Suppliers, Purchase Orders, and starter Raw Material items.

CREATE TABLE IF NOT EXISTS suppliers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  materials_summary VARCHAR(200) DEFAULT NULL,
  quality_score DECIMAL(4,1) NOT NULL DEFAULT 95.0,
  tier_label ENUM('Preferred', 'Approved') NOT NULL DEFAULT 'Approved',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_suppliers_name (name)
) ENGINE=InnoDB;

INSERT IGNORE INTO suppliers (name, materials_summary, quality_score, tier_label) VALUES
  ('GreenFields Grain Co.', 'Maize · Wheat', 98.0, 'Preferred'),
  ('Sun Valley Commodities', 'Rice · Millet', 95.0, 'Approved'),
  ('HarvestBridge Farms', 'Pulses · Oilseeds', 97.0, 'Approved');

INSERT IGNORE INTO products
  (category_id, product_kind, sku_barcode, name, unit, price, purchase_price, batch_number, stock_qty, location, reorder_level)
SELECT
  (SELECT id FROM categories WHERE name = 'Grains & seeds' LIMIT 1),
  'raw',
  seed.sku_barcode,
  seed.name,
  'KG',
  0.00,
  seed.purchase_price,
  seed.batch_number,
  seed.stock_qty,
  seed.location,
  seed.reorder_level
FROM (
  SELECT 'RM-MZ-001' AS sku_barcode, 'Maize Grain (Raw)' AS name, 78.00 AS purchase_price, 'RM-2026-01' AS batch_number, 4800.00 AS stock_qty, 'Warehouse A' AS location, 6000.00 AS reorder_level
  UNION ALL SELECT 'RM-WH-002', 'Wheat Grain (Raw)', 88.00, 'RM-2026-02', 7200.00, 'Warehouse A', 4000.00
  UNION ALL SELECT 'RM-RC-003', 'Paddy Rice (Raw)', 105.00, 'RM-2026-03', 1100.00, 'Warehouse B', 2000.00
) AS seed;

CREATE TABLE IF NOT EXISTS purchase_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_number VARCHAR(50) NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  raw_product_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  unit ENUM('kg', 'tons') NOT NULL DEFAULT 'kg',
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cash_account_id INT UNSIGNED DEFAULT NULL,
  expected_date DATE NOT NULL,
  status ENUM('Ordered', 'In transit', 'Received', 'Cancelled') NOT NULL DEFAULT 'Ordered',
  notes VARCHAR(500) DEFAULT NULL,
  received_at DATETIME DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_orders_po (po_number),
  KEY idx_purchase_orders_status (status, expected_date),
  CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_po_product FOREIGN KEY (raw_product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_po_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_po_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_po_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;
