<?php
declare(strict_types=1);

// Work photos in the first slide, behind the page headings and in the new "Our Work" part of the home page.
return [
    "ALTER TABLE slides ADD COLUMN photos TEXT NULL AFTER image_id",
    'ALTER TABLE pages ADD COLUMN banner_id INT UNSIGNED NULL AFTER image_id',
    'ALTER TABLE services ADD COLUMN banner_id INT UNSIGNED NULL AFTER image_id',
    static fn() => App\Models\Installer::workPhotos(),
];
