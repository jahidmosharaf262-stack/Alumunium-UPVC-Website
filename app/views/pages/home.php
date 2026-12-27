<?php
use App\Models\Home;
foreach (Home::all() as $key => $s) {
    if ($s['visible'] && $key !== 'highlights' && isset(Home::SECTIONS[$key])) {
        component($key, ['data' => $s['data']] + ($GLOBALS['preview'][$key] ?? []));
    }
}
if (!(Home::all()['hero']['visible'] ?? 0)): ?><h1 class="sr"><?= e($page['seo_title'] ?: setting('business_name')) ?></h1><?php endif;
