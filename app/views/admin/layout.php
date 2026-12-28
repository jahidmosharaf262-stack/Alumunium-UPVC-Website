<?php
use App\Controllers\AdminController as A;
use App\Core\{Csrf, View};
$now = explode('/', trim(App\Core\Kernel::path(), '/'))[1] ?? '';
$now = ['groups' => 'services', 'categories' => 'gallery', 'photos' => 'gallery', 'redirects' => 'seo'][$now] ?? $now;
echo View::make('admin/head', ['title' => $title]); ?>
<body data-token="<?= e(Csrf::token()) ?>" data-max="<?= App\Models\Media::limit() ?>"><a class="skip" href="#main">Skip to content</a>
<header class="bar"><button type="button" class="burger" aria-expanded="false" aria-controls="side"><?= icon('menu') ?><span class="sr">Menu</span></button><b><?= e(setting('business_name')) ?></b><a href="/" target="_blank"><?= icon('external', 18) ?> <span>View website</span></a></header>
<div class="shell"><nav class="side" id="side" aria-label="Admin menu"><ul>
<?php foreach (A::MENU as $k => [$label, $ic, $admin]): if ($admin && $user['role'] !== 'admin') { continue; } ?>
<li><a href="/admin<?= $k ? "/$k" : '' ?>"<?= $k === $now ? ' aria-current="page"' : '' ?>><?= icon($ic, 20) ?> <?= $label ?></a></li>
<?php endforeach ?></ul>
<form method="post" action="/admin/logout"><?= Csrf::field() ?><button><?= icon('logout', 20) ?> Log out</button></form></nav>
<main id="main" tabindex="-1"><?= View::make('admin/flash') ?><?= $body ?></main></div>
<dialog class="ask" aria-labelledby="ask-t"><h2 id="ask-t">Are you sure?</h2><p></p><div class="row"><button type="button" class="b b-danger" data-yes>Yes, delete</button><button type="button" class="b" data-no>Cancel</button></div></dialog>
<dialog class="picker" aria-labelledby="pick-t"><div class="row spread"><h2 id="pick-t">Choose a picture</h2><button type="button" class="b" data-no>Close</button></div>
<div class="row"><label class="sr" for="pick-q">Search pictures</label><input id="pick-q" type="search" placeholder="Search pictures"><label class="b b-main file">Upload new<input type="file" accept=".jpg,.jpeg,.png,.webp,.ico" multiple></label></div><p class="up-status" role="status"></p><div class="tiles"></div><div class="row"><button type="button" class="b" data-more hidden>Show more</button><button type="button" class="b b-main" data-done hidden>Use the chosen pictures</button></div></dialog>
</body></html>
