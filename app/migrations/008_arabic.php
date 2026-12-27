<?php
declare(strict_types=1);

// Arabic texts that were changed in Admin > Arabic text. The starting translation is in app/seeds/arabic.php.
return ['CREATE TABLE translations (id CHAR(40) PRIMARY KEY, en MEDIUMTEXT NOT NULL, ar MEDIUMTEXT NOT NULL, outdated TINYINT(1) NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'];
