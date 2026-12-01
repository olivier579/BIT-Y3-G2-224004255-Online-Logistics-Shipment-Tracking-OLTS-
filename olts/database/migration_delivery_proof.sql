-- Run this ONCE in phpMyAdmin (olts_db > SQL tab) if your database already exists.
-- A fresh import of the new schema.sql already contains this table.
USE olts_db;
-- 6. delivery_proofs: proof that a shipment was delivered (one row per delivered shipment).
--    photo = file name in storage/proofs/ (outside the public web folder), NULL = no photo.
CREATE TABLE IF NOT EXISTS delivery_proofs (
  proof_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shipment_id INT UNSIGNED NOT NULL,
  received_by VARCHAR(100) NOT NULL,
  note        VARCHAR(255) NULL,
  photo       VARCHAR(80)  NULL,
  recorded_by INT UNSIGNED NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (proof_id),
  UNIQUE KEY uq_proof_shipment (shipment_id),
  CONSTRAINT fk_proof_shipment FOREIGN KEY (shipment_id)
    REFERENCES shipments (shipment_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_proof_user FOREIGN KEY (recorded_by)
    REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
