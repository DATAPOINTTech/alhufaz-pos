-- Run once against an existing Alhufaz Agro POS database before deploying this upgrade.
-- Do not run this file after a fresh install.sql import.

UPDATE categories SET name = 'Grains & seeds' WHERE name = 'Grains & Flour';
UPDATE categories SET name = 'Oils & fats' WHERE name = 'Oils & Seeds';
UPDATE categories SET name = 'Animal feed' WHERE name = 'Animal Feed';
UPDATE categories SET name = 'Other' WHERE name = 'Other Products';

INSERT INTO categories (name, color_code)
SELECT 'Flour & meal', '#d4a644'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Flour & meal');
INSERT INTO categories (name, color_code)
SELECT 'Legumes & pulses', '#8a6b45'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Legumes & pulses');
INSERT INTO categories (name, color_code)
SELECT 'Bran & by-products', '#987b52'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Bran & by-products');
INSERT INTO categories (name, color_code)
SELECT 'Spices', '#c34a4a'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Spices');
INSERT INTO categories (name, color_code)
SELECT 'Packaged goods', '#2864dc'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Packaged goods');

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
  id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  account_type ENUM('Cash', 'Bank', 'Card', 'Mobile Money') NOT NULL,
  account_number VARCHAR(80) DEFAULT NULL,
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cash_accounts_type_active (account_type, active)
) ENGINE=InnoDB;
INSERT INTO cash_accounts (name, account_type, opening_balance)
VALUES ('Main Cash Drawer', 'Cash', 0.00);

CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_id INT NOT NULL,
  customer_id INT NOT NULL,
  cash_account_id INT DEFAULT NULL,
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
  cash_account_id INT NOT NULL,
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
  cash_account_id INT NOT NULL,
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
  cash_account_id INT NOT NULL,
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
  cash_account_id INT NOT NULL,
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

ALTER TABLE sales
  ADD CONSTRAINT fk_sales_cash_account FOREIGN KEY (cash_account_id)
    REFERENCES cash_accounts (id) ON UPDATE CASCADE ON DELETE SET NULL;
