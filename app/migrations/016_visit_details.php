<?php
declare(strict_types=1);

// What the visitor statistics on the Dashboard show: pages opened, kind of device, where the visitor came from and the first page.
return [
    "ALTER TABLE visits
      ADD pages SMALLINT UNSIGNED NOT NULL DEFAULT 1,
      ADD device VARCHAR(10) NOT NULL DEFAULT '',
      ADD browser VARCHAR(40) NOT NULL DEFAULT '',
      ADD source VARCHAR(40) NOT NULL DEFAULT '',
      ADD page VARCHAR(190) NOT NULL DEFAULT '/',
      ADD KEY newest (first_at)",
    // Visits of robots are only counted, so that the Dashboard can say how many were left out.
    'CREATE TABLE visit_robots (day DATE PRIMARY KEY, n INT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
