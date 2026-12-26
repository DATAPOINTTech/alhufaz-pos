-- Phase 1 upgrade: Product inventory attributes, stock movement audit trail, and sale returns.

ALTER TABLE products
  ADD COLUMN product_kind ENUM('raw', 'finished', 'packaging') NOT NULL DEFAULT 'finished' AFTER category_id,
  ADD COLUMN location VARCHAR(80) NOT NULL DEFAULT 'Finished Goods' AFTER stock_qty,
  ADD COLUMN reorder_level DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER location;

ALTER TABLE sales
  MODIFY COLUMN status ENUM('Completed', 'Draft', 'Quotation', 'Pending', 'Returned') NOT NULL DEFAULT 'Completed',
  ADD COLUMN returned_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER total_amount;

CREATE TABLE IF NOT EXISTS stock_movements (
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

CREATE TABLE IF NOT EXISTS sale_returns (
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

CREATE TABLE IF NOT EXISTS sale_return_items (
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
