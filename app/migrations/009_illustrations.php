<?php
declare(strict_types=1);

// Pages and services that still showed a drawing get a picture that matches their text. Nothing that was chosen in admin is changed.
return [static fn() => App\Models\Installer::illustrations()];
