-- Inventory Stock Management API schema
-- MySQL 8+ recommended (CHECK constraints enforced)

CREATE DATABASE IF NOT EXISTS inventory_api
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE inventory_api;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  sku VARCHAR(64) NOT NULL,
  current_stock INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku (sku),
  KEY idx_products_current_stock (current_stock),
  KEY idx_products_created_at (created_at),
  CONSTRAINT chk_products_current_stock_nonnegative CHECK (current_stock >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_movements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  type ENUM('IN','OUT') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_movements_product_created (product_id, created_at),
  KEY idx_movements_type_created (type, created_at),
  CONSTRAINT fk_movements_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_movements_quantity_positive CHECK (quantity > 0)
) ENGINE=InnoDB;

