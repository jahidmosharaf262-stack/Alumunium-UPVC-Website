<?php
declare(strict_types=1);

// A slide can be a finished banner that already has its own text. It is then shown whole, with the heading under it.
return ['ALTER TABLE slides ADD COLUMN banner TINYINT(1) NOT NULL DEFAULT 0 AFTER image_id'];
