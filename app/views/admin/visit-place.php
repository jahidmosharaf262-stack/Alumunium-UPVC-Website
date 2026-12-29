<?php
use App\Models\Visits;
/** The name of a place: an area of Qatar, a country (admin.js writes its name) or unknown. @var string $place */
if (isset(Visits::AREAS[$place])): ?><span><?= Visits::AREAS[$place][0] ?></span><?php elseif ($place === 'QA'): ?><span>Qatar, area not known</span><?php elseif ($place === ''): ?><span>Country not known</span><?php else: ?><span data-country="<?= e($place) ?>" translate="no"><?= e($place) ?></span><?php endif ?>
