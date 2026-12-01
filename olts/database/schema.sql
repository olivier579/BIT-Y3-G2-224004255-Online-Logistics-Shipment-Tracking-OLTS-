-- OLTS core schema (3NF entities plus documented shipment status cache) - MySQL 8 / MariaDB 10.4+
-- Import this file first, then seed.sql.

CREATE DATABASE  olts_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE olts_db;


-- 1. users: every login (clients and staff)
CREATE TABLE users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,           -- result of password_hash()
    role          ENUM('client','staff','admin') NOT NULL DEFAULT 'client',
  profile_picture VARCHAR(80) NULL,                 -- file name of the uploaded picture (NULL = none)
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- 2. clients: customer companies. user_id links a client record to its login
CREATE TABLE clients (
  client_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NULL,
  company_name VARCHAR(120) NOT NULL,
  contact_name VARCHAR(100) NOT NULL,
  phone        VARCHAR(20)  NOT NULL,
  email        VARCHAR(120) NOT NULL,
  PRIMARY KEY (client_id),
  UNIQUE KEY uq_clients_user (user_id),
  KEY idx_clients_email (email),
  CONSTRAINT fk_clients_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shipments (
  shipment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id   INT UNSIGNED NOT NULL,
  tracking_no VARCHAR(25)  NOT NULL,
  origin      VARCHAR(120) NOT NULL,
  destination VARCHAR(120) NOT NULL,
  status      ENUM('Pending','Picked Up','In Transit','At Delivery Hub','Delivered','Exception')
              NOT NULL DEFAULT 'Pending',
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (shipment_id),
  UNIQUE KEY uq_shipments_tracking (tracking_no),
  KEY idx_shipments_client (client_id),
  KEY idx_shipments_status (status),
  CONSTRAINT fk_shipments_client FOREIGN KEY (client_id)
    REFERENCES clients (client_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_shipments_created_by FOREIGN KEY (created_by)
    REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shipment_updates (
  update_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shipment_id INT UNSIGNED NOT NULL,
  status      ENUM('Pending','Picked Up','In Transit','At Delivery Hub','Delivered','Exception')
              NOT NULL,
  location    VARCHAR(120) NOT NULL,
  updated_by  INT UNSIGNED NULL,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (update_id),
  KEY idx_updates_shipment_time (shipment_id, updated_at),
  CONSTRAINT fk_updates_shipment FOREIGN KEY (shipment_id)
    REFERENCES shipments (shipment_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_updates_user FOREIGN KEY (updated_by)
    REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  reset_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (reset_id),
  UNIQUE KEY uq_password_resets_token (token_hash),
  KEY idx_password_resets_user_created (user_id, created_at),
  KEY idx_password_resets_expiry (expires_at),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE delivery_proofs (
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