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
  sku_barcode VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  unit VARCHAR(50) NOT NULL DEFAULT 'KG',
  price DECIMAL(12,2) NOT NULL,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  batch_number VARCHAR(50) DEFAULT NULL,
  stock_qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku_barcode (sku_barcode),
  KEY idx_products_category (category_id),
  KEY idx_products_name (name),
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
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  cash_account_id INT UNSIGNED DEFAULT NULL,
  status ENUM('Completed', 'Draft', 'Quotation', 'Pending') NOT NULL DEFAULT 'Completed',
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
