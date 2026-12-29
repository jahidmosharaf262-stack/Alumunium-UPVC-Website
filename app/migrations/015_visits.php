<?php
declare(strict_types=1);

// Who is on the website, for the map on the Dashboard. A visitor is a random number that the browser makes anew every day.
// "place" is a country, an area of Qatar (Visits::AREAS) or empty. The internet address itself is never saved.
return ["CREATE TABLE visits (
  day DATE NOT NULL,
  visitor CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  place CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
  first_at DATETIME NOT NULL,
  last_at DATETIME NOT NULL,
  PRIMARY KEY (day, visitor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"];
