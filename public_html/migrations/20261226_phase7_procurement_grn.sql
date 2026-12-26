-- Phase 7 upgrade: Weighbridge GRN fields, Maund unit support, and supplier payments ledger.

ALTER TABLE purchase_orders
  MODIFY COLUMN unit ENUM('kg', 'tons', 'maund') NOT NULL DEFAULT 'kg',
  ADD COLUMN received_qty DECIMAL(12,2) DEFAULT NULL AFTER quantity,
  ADD COLUMN weighbridge_ref VARCHAR(120) DEFAULT NULL AFTER received_qty,
  ADD COLUMN arrival_moisture DECIMAL(5,2) DEFAULT NULL AFTER weighbridge_ref;

CREATE TABLE IF NOT EXISTS supplier_payments (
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
