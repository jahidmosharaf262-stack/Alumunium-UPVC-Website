<?php
declare(strict_types=1);

// Quotations made in Admin > Quotations. The lines are kept as a list, so an old quotation never changes when a rate changes.
return ["CREATE TABLE quotations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(40) NOT NULL UNIQUE,
  token CHAR(32) NOT NULL UNIQUE,
  lang CHAR(2) NOT NULL DEFAULT 'en',
  status VARCHAR(20) NOT NULL DEFAULT 'Draft',
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  location VARCHAR(190) NOT NULL DEFAULT '',
  issued DATE NOT NULL,
  valid_until DATE NULL,
  size_unit VARCHAR(4) NOT NULL DEFAULT 'cm',
  currency VARCHAR(12) NOT NULL DEFAULT '',
  items MEDIUMTEXT NOT NULL,
  discount_type VARCHAR(10) NOT NULL DEFAULT 'none',
  discount DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax_label VARCHAR(40) NOT NULL DEFAULT '',
  tax_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(16,2) NOT NULL DEFAULT 0,
  total DECIMAL(16,2) NOT NULL DEFAULT 0,
  terms TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  KEY quote_list (deleted_at, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"];
