-- Create a database in cPanel, select it in phpMyAdmin, then import this file.

CREATE TABLE customers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_customers_phone (phone),
  KEY idx_customers_name (name)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  color_code VARCHAR(10) DEFAULT '#3b82f6',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED DEFAULT NULL,
  product_kind ENUM('raw', 'finished', 'packaging') NOT NULL DEFAULT 'finished',
  sku_barcode VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  unit VARCHAR(50) NOT NULL DEFAULT 'KG',
  price DECIMAL(12,2) NOT NULL,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  batch_number VARCHAR(50) DEFAULT NULL,
  stock_qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  location VARCHAR(80) NOT NULL DEFAULT 'Finished Goods',
  reorder_level DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku_barcode (sku_barcode),
  KEY idx_products_category (category_id),
  KEY idx_products_name (name),
  KEY idx_products_active_kind (active, product_kind),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_products_price CHECK (price >= 0),
  CONSTRAINT chk_products_stock CHECK (stock_qty >= 0)
) ENGINE=InnoDB;

CREATE TABLE sales (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_no VARCHAR(50) NOT NULL,
  customer_id INT UNSIGNED NOT NULL DEFAULT 1,
  sale_date DATE NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_type ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
  discount_val DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  additional_charges DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  returned_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  cash_account_id INT UNSIGNED DEFAULT NULL,
  status ENUM('Completed', 'Draft', 'Quotation', 'Pending', 'Returned') NOT NULL DEFAULT 'Completed',
  notes TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sales_invoice_no (invoice_no),
  KEY idx_sales_customer (customer_id),
  KEY idx_sales_date (sale_date),
  CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id)
    REFERENCES customers (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  unit VARCHAR(50) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  batch_number VARCHAR(50) DEFAULT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_sale_items_sale (sale_id),
  KEY idx_sale_items_product (product_id),
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id)
    REFERENCES sales (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_sale_items_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE installation_state (
  id TINYINT UNSIGNED NOT NULL,
  setup_complete TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

INSERT INTO installation_state (id, setup_complete) VALUES (1, 0);

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(80) NOT NULL,
  display_name VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  recovery_code_hash VARCHAR(255) DEFAULT NULL,
  role ENUM('Admin', 'Sales') NOT NULL DEFAULT 'Sales',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role_active (role, active)
) ENGINE=InnoDB;

CREATE TABLE app_settings (
  setting_key VARCHAR(60) NOT NULL,
  setting_value VARCHAR(500) NOT NULL,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_app_settings_user FOREIGN KEY (updated_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO app_settings (setting_key, setting_value) VALUES
  ('company_name', 'USMAN AGRO PROCESSING'),
  ('receipt_phone', ''),
  ('receipt_address', ''),
  ('receipt_footer', 'Thank you for your business.'),
  ('printer_width', '80');

CREATE TABLE user_permissions (
  user_id INT UNSIGNED NOT NULL,
  permission_code VARCHAR(60) NOT NULL,
  allowed TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, permission_code),
  CONSTRAINT fk_user_permissions_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cash_accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  account_type ENUM('Cash', 'Bank', 'Card', 'Mobile Money') NOT NULL,
  account_number VARCHAR(80) DEFAULT NULL,
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cash_accounts_type_active (account_type, active)
) ENGINE=InnoDB;

ALTER TABLE sales
  ADD CONSTRAINT fk_sales_cash_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE SET NULL;

CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  cash_account_id INT UNSIGNED DEFAULT NULL,
  amount DECIMAL(12,2) NOT NULL,
  tendered_amount DECIMAL(12,2) NOT NULL,
  change_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  payment_method VARCHAR(50) NOT NULL,
  reference VARCHAR(120) DEFAULT NULL,
  notes VARCHAR(500) DEFAULT NULL,
  received_at DATETIME NOT NULL,
  received_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_payments_sale (sale_id),
  KEY idx_payments_customer (customer_id),
  KEY idx_payments_account_date (cash_account_id, received_at),
  CONSTRAINT fk_payments_sale FOREIGN KEY (sale_id)
    REFERENCES sales (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id)
    REFERENCES customers (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_payments_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_payments_user FOREIGN KEY (received_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_payments_amount CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE account_transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cash_account_id INT UNSIGNED NOT NULL,
  payment_id INT UNSIGNED DEFAULT NULL,
  transaction_date DATE NOT NULL,
  direction ENUM('credit', 'debit') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  description VARCHAR(255) NOT NULL,
  reference VARCHAR(120) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_account_transactions_payment (payment_id),
  KEY idx_account_transactions_account_date (cash_account_id, transaction_date),
  CONSTRAINT fk_account_transactions_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_account_transactions_payment FOREIGN KEY (payment_id)
    REFERENCES payments (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_account_transactions_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_account_transactions_amount CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE statement_imports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cash_account_id INT UNSIGNED NOT NULL,
  filename VARCHAR(255) NOT NULL,
  file_hash CHAR(64) NOT NULL,
  imported_by INT UNSIGNED DEFAULT NULL,
  imported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_statement_imports_account (cash_account_id),
  UNIQUE KEY uq_statement_imports_file_hash (cash_account_id, file_hash),
  CONSTRAINT fk_statement_imports_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_statement_imports_user FOREIGN KEY (imported_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bank_statement_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cash_account_id INT UNSIGNED NOT NULL,
  import_id INT UNSIGNED DEFAULT NULL,
  transaction_date DATE NOT NULL,
  description VARCHAR(255) NOT NULL,
  reference VARCHAR(120) DEFAULT NULL,
  amount DECIMAL(12,2) NOT NULL,
  matched_transaction_id INT UNSIGNED DEFAULT NULL,
  match_status ENUM('unmatched', 'matched', 'ignored') NOT NULL DEFAULT 'unmatched',
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_statement_lines_account_status (cash_account_id, match_status, transaction_date),
  KEY idx_statement_lines_import (import_id),
  UNIQUE KEY uq_statement_matched_transaction (matched_transaction_id),
  CONSTRAINT fk_statement_lines_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_statement_lines_import FOREIGN KEY (import_id)
    REFERENCES statement_imports (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_statement_lines_transaction FOREIGN KEY (matched_transaction_id)
    REFERENCES account_transactions (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_statement_lines_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bank_reconciliations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cash_account_id INT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  statement_closing_balance DECIMAL(12,2) NOT NULL,
  ledger_closing_balance DECIMAL(12,2) NOT NULL,
  difference DECIMAL(12,2) NOT NULL,
  status ENUM('Balanced', 'Variance') NOT NULL,
  notes VARCHAR(1000) DEFAULT NULL,
  reconciled_by INT UNSIGNED DEFAULT NULL,
  reconciled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bank_reconciliations_account_period (cash_account_id, period_end),
  CONSTRAINT fk_bank_reconciliations_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bank_reconciliations_user FOREIGN KEY (reconciled_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_bank_reconciliation_period CHECK (period_end >= period_start)
) ENGINE=InnoDB;

CREATE TABLE bank_reconciliation_lines (
  reconciliation_id INT UNSIGNED NOT NULL,
  statement_line_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (reconciliation_id, statement_line_id),
  UNIQUE KEY uq_reconciled_statement_line (statement_line_id),
  CONSTRAINT fk_reconciliation_lines_reconciliation FOREIGN KEY (reconciliation_id)
    REFERENCES bank_reconciliations (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_reconciliation_lines_statement FOREIGN KEY (statement_line_id)
    REFERENCES bank_statement_lines (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO cash_accounts (name, account_type, opening_balance) VALUES
  ('Main Cash Drawer', 'Cash', 0.00);

INSERT INTO customers (id, name, phone) VALUES
  (1, 'Walk-in Customer', NULL);

INSERT INTO categories (name, color_code) VALUES
  ('Grains & seeds', '#d98b22'),
  ('Flour & meal', '#d4a644'),
  ('Oils & fats', '#16855b'),
  ('Legumes & pulses', '#8a6b45'),
  ('Bran & by-products', '#987b52'),
  ('Animal feed', '#7357c8'),
  ('Spices', '#c34a4a'),
  ('Packaged goods', '#2864dc'),
  ('Other', '#667085');

INSERT INTO products
  (category_id, sku_barcode, name, unit, price, purchase_price, batch_number, stock_qty)
VALUES
  (2, 'AGRO-0001', 'Maize Flour', 'KG', 125.00, 0.00, 'MF-2026-01', 180.00),
  (1, 'AGRO-0002', 'Millet Grain', 'KG', 95.00, 0.00, 'MG-2026-02', 240.00),
  (3, 'AGRO-0003', 'Groundnut Oil', 'L', 680.00, 0.00, 'GO-2026-01', 72.00),
  (4, 'AGRO-0004', 'Sesame Seed', 'KG', 420.00, 0.00, 'SS-2026-03', 56.00),
  (6, 'AGRO-0005', 'Poultry Feed', 'KG', 210.00, 0.00, 'PF-2026-02', 96.00),
  (5, 'AGRO-0006', 'Rice Bran', 'KG', 70.00, 0.00, 'RB-2026-01', 110.00);

INSERT INTO products
  (category_id, sku_barcode, name, unit, price, purchase_price, stock_qty)
SELECT category_id, sku_barcode, name, 'KG', 0.00, 0.00, 0.00
FROM (
  SELECT (SELECT id FROM categories WHERE name = 'Animal feed') AS category_id,
         'UAP-BK-40' AS sku_barcode, 'Banola Khali 40 KG' AS name
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Bran & by-products'),
         'UAP-CH-32', 'Choker 32 KG'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Bran & by-products'),
         'UAP-CH-34', 'Choker 34 KG'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Flour & meal'),
         'UAP-DAL-40', 'Dalya 40 KG'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Other'),
         'UAP-HILAL-26', 'Hilal 26'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Animal feed'),
         'UAP-KB-FEED', 'K.B Feed'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Animal feed'),
         'UAP-MAKAI-GULOTAN', 'Makai Gulotan'
) AS image_products;

CREATE TABLE license_installations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  installation_uid VARCHAR(64) NOT NULL,
  company_name VARCHAR(150) NOT NULL,
  domain_host VARCHAR(190) DEFAULT NULL,
  contact_name VARCHAR(120) DEFAULT NULL,
  contact_phone VARCHAR(40) DEFAULT NULL,
  contact_email VARCHAR(150) DEFAULT NULL,
  license_key VARCHAR(64) NOT NULL,
  plan_tier ENUM('standard', 'pro', 'enterprise') NOT NULL DEFAULT 'standard',
  billing_cycle ENUM('monthly', 'yearly') NOT NULL DEFAULT 'monthly',
  price_pkr DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status ENUM('active', 'disabled', 'expired') NOT NULL DEFAULT 'active',
  activated_at DATETIME DEFAULT NULL,
  expires_at DATETIME NOT NULL,
  last_seen_at DATETIME DEFAULT NULL,
  app_version VARCHAR(32) DEFAULT '2.0.0',
  notes VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_license_install_uid (installation_uid),
  UNIQUE KEY uq_license_key (license_key),
  KEY idx_license_status_tier (status, plan_tier),
  KEY idx_license_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE license_events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  installation_id INT UNSIGNED NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  details VARCHAR(500) DEFAULT NULL,
  actor VARCHAR(120) NOT NULL DEFAULT 'System',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_license_events_install (installation_id, created_at),
  CONSTRAINT fk_license_events_install FOREIGN KEY (installation_id)
    REFERENCES license_installations (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO app_settings (setting_key, setting_value) VALUES
  ('default_language', 'en'),
  ('default_theme', 'light'),
  ('license_portal_url', '');

CREATE TABLE stock_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  movement_type ENUM('sale', 'quote_convert', 'return', 'purchase_receipt', 'processing_in', 'processing_out', 'packaging', 'adjustment') NOT NULL,
  quantity_delta DECIMAL(12,2) NOT NULL,
  balance_after DECIMAL(12,2) NOT NULL,
  reference_type VARCHAR(40) DEFAULT NULL,
  reference_id INT UNSIGNED DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stock_movements_product_date (product_id, created_at),
  KEY idx_stock_movements_ref (reference_type, reference_id),
  CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_stock_movements_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sale_returns (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_id INT UNSIGNED NOT NULL,
  return_no VARCHAR(50) NOT NULL,
  return_date DATE NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cash_account_id INT UNSIGNED DEFAULT NULL,
  payment_method VARCHAR(50) DEFAULT NULL,
  reason VARCHAR(500) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sale_returns_no (return_no),
  KEY idx_sale_returns_sale (sale_id),
  CONSTRAINT fk_sale_returns_sale FOREIGN KEY (sale_id)
    REFERENCES sales (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_sale_returns_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_sale_returns_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sale_return_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  return_id INT UNSIGNED NOT NULL,
  sale_item_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_sale_return_items_ret (return_id),
  KEY idx_sale_return_items_sale_item (sale_item_id),
  CONSTRAINT fk_sale_return_items_ret FOREIGN KEY (return_id)
    REFERENCES sale_returns (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_sale_return_items_sale_item FOREIGN KEY (sale_item_id)
    REFERENCES sale_items (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sale_return_items_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_sale_return_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE suppliers (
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

INSERT INTO suppliers (name, materials_summary, quality_score, tier_label) VALUES
  ('GreenFields Grain Co.', 'Maize · Wheat', 98.0, 'Preferred'),
  ('Sun Valley Commodities', 'Rice · Millet', 95.0, 'Approved'),
  ('HarvestBridge Farms', 'Pulses · Oilseeds', 97.0, 'Approved');

INSERT INTO products
  (category_id, product_kind, sku_barcode, name, unit, price, purchase_price, batch_number, stock_qty, location, reorder_level)
VALUES
  (1, 'raw', 'RM-MZ-001', 'Maize Grain (Raw)', 'KG', 0.00, 78.00, 'RM-2026-01', 4800.00, 'Warehouse A', 6000.00),
  (1, 'raw', 'RM-WH-002', 'Wheat Grain (Raw)', 'KG', 0.00, 88.00, 'RM-2026-02', 7200.00, 'Warehouse A', 4000.00),
  (1, 'raw', 'RM-RC-003', 'Paddy Rice (Raw)', 'KG', 0.00, 105.00, 'RM-2026-03', 1100.00, 'Warehouse B', 2000.00);

CREATE TABLE purchase_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_number VARCHAR(50) NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  raw_product_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  received_qty DECIMAL(12,2) DEFAULT NULL,
  weighbridge_ref VARCHAR(120) DEFAULT NULL,
  arrival_moisture DECIMAL(5,2) DEFAULT NULL,
  unit ENUM('kg', 'tons', 'maund') NOT NULL DEFAULT 'kg',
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

CREATE TABLE supplier_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_order_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  cash_account_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  reference VARCHAR(120) DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  paid_at DATETIME NOT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_supplier_payments_po (purchase_order_id),
  KEY idx_supplier_payments_supplier (supplier_id),
  CONSTRAINT fk_sup_pay_po FOREIGN KEY (purchase_order_id)
    REFERENCES purchase_orders (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_sup_pay_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sup_pay_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sup_pay_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_sup_pay_amount CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE processing_batches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_code VARCHAR(50) NOT NULL,
  input_product_id INT UNSIGNED NOT NULL,
  output_product_id INT UNSIGNED NOT NULL,
  byproduct_product_id INT UNSIGNED DEFAULT NULL,
  line_name VARCHAR(80) NOT NULL,
  input_qty DECIMAL(12,2) NOT NULL,
  output_qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  byproduct_qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  yield_pct DECIMAL(5,2) NOT NULL DEFAULT 82.00,
  progress_pct TINYINT UNSIGNED NOT NULL DEFAULT 10,
  status ENUM('In progress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'In progress',
  started_by INT UNSIGNED DEFAULT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_processing_batch_code (batch_code),
  KEY idx_processing_status (status, started_at),
  CONSTRAINT fk_proc_input FOREIGN KEY (input_product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_proc_output FOREIGN KEY (output_product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_proc_byproduct FOREIGN KEY (byproduct_product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_proc_user FOREIGN KEY (started_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_proc_input_qty CHECK (input_qty > 0)
) ENGINE=InnoDB;

CREATE TABLE quality_inspections (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  inspection_code VARCHAR(50) NOT NULL,
  batch_id INT UNSIGNED DEFAULT NULL,
  lot_reference VARCHAR(80) NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  moisture_pct DECIMAL(5,2) NOT NULL,
  grade ENUM('Grade A', 'Grade B', 'Grade C') NOT NULL DEFAULT 'Grade A',
  result ENUM('Passed', 'On hold', 'Rejected') NOT NULL DEFAULT 'Passed',
  inspector_name VARCHAR(120) NOT NULL,
  notes VARCHAR(500) DEFAULT NULL,
  inspected_date DATE NOT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_qc_code (inspection_code),
  KEY idx_qc_result_date (result, inspected_date),
  CONSTRAINT fk_qc_batch FOREIGN KEY (batch_id)
    REFERENCES processing_batches (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_qc_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_qc_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE packaging_runs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  run_code VARCHAR(50) NOT NULL,
  batch_id INT UNSIGNED DEFAULT NULL,
  source_product_id INT UNSIGNED DEFAULT NULL,
  target_product_id INT UNSIGNED NOT NULL,
  pack_size_kg DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  pack_count INT UNSIGNED NOT NULL,
  packaging_line VARCHAR(80) NOT NULL DEFAULT 'Pack line A',
  operator_name VARCHAR(120) NOT NULL,
  status ENUM('Complete') NOT NULL DEFAULT 'Complete',
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pack_run_code (run_code),
  KEY idx_pack_run_date (created_at),
  CONSTRAINT fk_pack_batch FOREIGN KEY (batch_id)
    REFERENCES processing_batches (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pack_source FOREIGN KEY (source_product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pack_target FOREIGN KEY (target_product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pack_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_pack_count CHECK (pack_count > 0)
) ENGINE=InnoDB;

CREATE TABLE dispatches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dispatch_code VARCHAR(50) NOT NULL,
  sale_id INT UNSIGNED DEFAULT NULL,
  customer_name VARCHAR(150) NOT NULL,
  route_name VARCHAR(120) NOT NULL,
  order_count INT UNSIGNED NOT NULL DEFAULT 1,
  departure_time VARCHAR(40) NOT NULL DEFAULT 'Today',
  status ENUM('Ready', 'In transit', 'Delivered') NOT NULL DEFAULT 'Ready',
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dispatch_code (dispatch_code),
  KEY idx_dispatch_status (status, created_at),
  CONSTRAINT fk_dispatch_sale FOREIGN KEY (sale_id)
    REFERENCES sales (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_dispatch_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
