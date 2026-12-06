CREATE DATABASE IF NOT EXISTS finance_dashboard
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE finance_dashboard;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  type ENUM('income', 'expense', 'both') NOT NULL DEFAULT 'expense',
  color CHAR(7) NOT NULL DEFAULT '#6366f1',
  budget_amount DECIMAL(15, 2) UNSIGNED NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY categories_name_type_unique (name, type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NULL,
  type ENUM('income', 'expense') NOT NULL,
  description VARCHAR(180) NOT NULL,
  amount DECIMAL(15, 2) UNSIGNED NOT NULL,
  transaction_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY transactions_date_type_index (transaction_date, type),
  KEY transactions_category_id_index (category_id),
  CONSTRAINT transactions_category_id_foreign
    FOREIGN KEY (category_id) REFERENCES categories (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS savings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  target_amount DECIMAL(15, 2) UNSIGNED NOT NULL,
  saved_amount DECIMAL(15, 2) UNSIGNED NOT NULL DEFAULT 0,
  target_date DATE NULL,
  color CHAR(7) NOT NULL DEFAULT '#6366f1',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY savings_target_date_index (target_date)
) ENGINE=InnoDB;
