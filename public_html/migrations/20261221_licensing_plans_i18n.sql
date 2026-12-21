-- Run once against an existing Alhufaz / Usman Agro POS database
-- Adds software plan tiers (Standard / Pro / Enterprise), PKR Monthly/Yearly licensing,
-- company installation registry, and license audit history.

CREATE TABLE IF NOT EXISTS license_installations (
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

CREATE TABLE IF NOT EXISTS license_events (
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

INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES
  ('default_language', 'en'),
  ('default_theme', 'light'),
  ('license_portal_url', '');
