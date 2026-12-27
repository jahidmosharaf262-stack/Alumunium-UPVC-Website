<?php
declare(strict_types=1);

$t = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
$seo = "seo_title VARCHAR(190) NOT NULL DEFAULT '', seo_description VARCHAR(320) NOT NULL DEFAULT '', seo_image_id INT UNSIGNED NULL, noindex TINYINT(1) NOT NULL DEFAULT 0";

return [
    "CREATE TABLE settings (skey VARCHAR(64) PRIMARY KEY, svalue TEXT NOT NULL)$t",

    "CREATE TABLE users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, username VARCHAR(60) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL, role ENUM('admin','editor') NOT NULL DEFAULT 'editor', active TINYINT(1) NOT NULL DEFAULT 1,
        session_version INT UNSIGNED NOT NULL DEFAULT 1, last_login_at DATETIME NULL, created_at DATETIME NOT NULL)$t",

    "CREATE TABLE password_resets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)$t",

    "CREATE TABLE login_attempts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(190) NOT NULL, ip_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL,
        INDEX (username, created_at), INDEX (ip_hash, created_at))$t",

    "CREATE TABLE rate_limits (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, bucket VARCHAR(40) NOT NULL, ip_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL, INDEX (bucket, ip_hash, created_at))$t",

    "CREATE TABLE media (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, file VARCHAR(190) NOT NULL, original_name VARCHAR(190) NOT NULL, alt VARCHAR(255) NOT NULL DEFAULT '',
        width INT UNSIGNED NOT NULL, height INT UNSIGNED NOT NULL, bytes INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, deleted_at DATETIME NULL, INDEX (deleted_at))$t",

    "CREATE TABLE service_groups (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, sort INT NOT NULL DEFAULT 0)$t",

    "CREATE TABLE services (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, group_id INT UNSIGNED NULL, slug VARCHAR(150) NOT NULL, title VARCHAR(150) NOT NULL, menu_label VARCHAR(80) NOT NULL DEFAULT '',
        heading VARCHAR(190) NOT NULL DEFAULT '', card_text VARCHAR(255) NOT NULL DEFAULT '', drawing VARCHAR(40) NOT NULL DEFAULT 'window', image_id INT UNSIGNED NULL,
        intro MEDIUMTEXT NOT NULL, works LONGTEXT NOT NULL, benefits LONGTEXT NOT NULL, gallery LONGTEXT NOT NULL, faq LONGTEXT NOT NULL, related LONGTEXT NOT NULL,
        status ENUM('draft','published') NOT NULL DEFAULT 'draft', sort INT NOT NULL DEFAULT 0, $seo,
        created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME NULL, INDEX (slug), INDEX (status, deleted_at, sort))$t",

    "CREATE TABLE pages (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(150) NOT NULL, title VARCHAR(150) NOT NULL, heading VARCHAR(190) NOT NULL DEFAULT '',
        template VARCHAR(30) NOT NULL DEFAULT 'page', intro TEXT NOT NULL, content MEDIUMTEXT NOT NULL, image_id INT UNSIGNED NULL,
        status ENUM('draft','published') NOT NULL DEFAULT 'draft', is_system TINYINT(1) NOT NULL DEFAULT 0, sort INT NOT NULL DEFAULT 0, $seo,
        created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME NULL, INDEX (slug))$t",

    "CREATE TABLE home_sections (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, skey VARCHAR(40) NOT NULL UNIQUE, visible TINYINT(1) NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, data LONGTEXT NOT NULL)$t",

    "CREATE TABLE slides (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, heading VARCHAR(190) NOT NULL, text VARCHAR(500) NOT NULL DEFAULT '', image_id INT UNSIGNED NULL, drawing VARCHAR(40) NOT NULL DEFAULT 'hero-glass',
        button1_text VARCHAR(60) NOT NULL DEFAULT '', button1_url VARCHAR(255) NOT NULL DEFAULT '', button2_text VARCHAR(60) NOT NULL DEFAULT '', button2_url VARCHAR(255) NOT NULL DEFAULT '',
        status ENUM('draft','published') NOT NULL DEFAULT 'published', sort INT NOT NULL DEFAULT 0, deleted_at DATETIME NULL)$t",

    "CREATE TABLE gallery_categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, drawing VARCHAR(40) NOT NULL DEFAULT 'window', sort INT NOT NULL DEFAULT 0)$t",

    "CREATE TABLE gallery_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, media_id INT UNSIGNED NOT NULL, category_id INT UNSIGNED NULL, caption VARCHAR(190) NOT NULL DEFAULT '', alt VARCHAR(255) NOT NULL DEFAULT '',
        sort INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, deleted_at DATETIME NULL, INDEX (category_id, sort))$t",

    "CREATE TABLE testimonials (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, detail VARCHAR(150) NOT NULL DEFAULT '', review TEXT NOT NULL,
        status ENUM('draft','published') NOT NULL DEFAULT 'draft', sort INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, deleted_at DATETIME NULL)$t",

    "CREATE TABLE menu_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, location ENUM('header','services','footer') NOT NULL, label VARCHAR(80) NOT NULL, url VARCHAR(255) NOT NULL DEFAULT '',
        kind ENUM('link','services','button') NOT NULL DEFAULT 'link', visible TINYINT(1) NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)$t",

    "CREATE TABLE enquiries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, form VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL, location VARCHAR(190) NOT NULL DEFAULT '',
        service_id INT UNSIGNED NULL, service_name VARCHAR(150) NOT NULL DEFAULT '', message TEXT NOT NULL, source_url VARCHAR(255) NOT NULL DEFAULT '',
        status ENUM('New','Contacted','Quoted','Won','Lost') NOT NULL DEFAULT 'New', email_sent TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, deleted_at DATETIME NULL, INDEX (status, created_at), INDEX (created_at))$t",

    "CREATE TABLE appointments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL, location VARCHAR(190) NOT NULL,
        service_id INT UNSIGNED NULL, service_name VARCHAR(150) NOT NULL DEFAULT '', preferred_date DATE NOT NULL, preferred_time VARCHAR(20) NOT NULL DEFAULT '', message TEXT NOT NULL, source_url VARCHAR(255) NOT NULL DEFAULT '',
        status ENUM('Pending','Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending', email_sent TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, deleted_at DATETIME NULL, INDEX (preferred_date), INDEX (status))$t",

    "CREATE TABLE notes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kind ENUM('enquiries','appointments') NOT NULL, ref_id INT UNSIGNED NOT NULL, user_name VARCHAR(120) NOT NULL, note TEXT NOT NULL, created_at DATETIME NOT NULL, INDEX (kind, ref_id))$t",

    "CREATE TABLE redirects (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, from_path VARCHAR(190) NOT NULL UNIQUE, to_path VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL)$t",

    "CREATE TABLE activity (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, action VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, INDEX (created_at))$t",
];
