-- Phase 3 upgrade: Milling/Processing Batches, Quality Control, Packaging Runs, and Distribution Dispatches.

CREATE TABLE IF NOT EXISTS processing_batches (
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

CREATE TABLE IF NOT EXISTS quality_inspections (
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

CREATE TABLE IF NOT EXISTS packaging_runs (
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

CREATE TABLE IF NOT EXISTS dispatches (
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
