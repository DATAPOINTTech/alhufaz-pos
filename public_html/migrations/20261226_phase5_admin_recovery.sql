-- Phase 5 upgrade: Per-admin one-time emergency recovery codes.

ALTER TABLE users
  ADD COLUMN recovery_code_hash VARCHAR(255) DEFAULT NULL AFTER password_hash;
