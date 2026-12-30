<?php
use App\Controllers\AdminController as A;
use App\Core\{Csrf, View};
use App\Models\Media;
$now = explode('/', trim(App\Core\Kernel::path(), '/'))[1] ?? '';
$now = ['groups' => 'services', 'categories' => 'gallery', 'photos' => 'gallery', 'redirects' => 'seo'][$now] ?? $now;
[, $icon, , $tone] = array_merge(...array_values(A::MENU))[$now] ?? ['', 'doc', false, 'blue'];
$logo = ($i = (int) setting('logo_id')) ? Media::get($i) : null;
// Every page gets the icon and the colour of its menu item in front of its heading.
$body = preg_replace('/<h1>/', '<h1 class="with"><span class="chip">' . icon($icon, 24) . '</span> ', $body, 1);
echo View::make('admin/head', ['title' => $title]); ?>
<body data-token="<?= e(Csrf::token()) ?>" data-max="<?= Media::limit() ?>"><a class="skip" href="#main">Skip to content</a>
<header class="bar"><button type="button" class="burger" data-menu aria-expanded="false" aria-controls="side"><?= icon('menu') ?><span class="sr">Menu</span></button><a class="bar-n" href="/admin"><?php if ($logo): ?><img src="<?= e(Media::thumb($logo)) ?>" alt=""><?php endif ?><b translate="no"><?= e(App\Models\Quote::own('business_name', App\Core\AdminText::ar() ? 'ar' : 'en')) ?></b></a><a class="lang bar-b" href="/admin/language/<?= App\Core\AdminText::ar() ? 'en' : 'ar' ?>" lang="<?= App\Core\AdminText::ar() ? 'en' : 'ar' ?>" translate="no"><?= icon('globe', 18) ?> <span><?= App\Core\AdminText::ar() ? 'English' : 'العربية' ?></span></a><a class="bar-b site" href="/" target="_blank"><?= icon('external', 18) ?> <span>View website</span></a><a class="bar-u" href="/admin/account" title="My account"><i aria-hidden="true" translate="no"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></i><span translate="no"><?= e($user['name']) ?></span></a></header>
<div class="shell"><nav class="side" id="side" aria-label="Admin menu">
<?php foreach (A::MENU as $head => $items): $items = array_filter($items, static fn($x) => !$x[2] || $user['role'] === 'admin'); if (!$items) { continue; } ?>
<?php if ($head !== ''): [$gi, $gc] = A::GROUPS[$head]; $sum = array_sum(array_intersect_key($new, $items)); ?><details name="side" class="c-<?= $gc ?>"<?= isset($items[$now]) ? ' open' : '' ?>><summary><span class="chip"><?= icon($gi, 18) ?></span> <?= $head ?><?php if ($sum): ?><em><?= $sum ?><span class="sr"> new</span></em><?php endif ?><?= icon('down', 16) ?></summary><?php endif ?><ul>
<?php foreach ($items as $k => [$label, $ic, , $c]): ?>
<li><a class="c-<?= $c ?>" href="/admin<?= $k ? "/$k" : '' ?>"<?= $k === $now ? ' aria-current="page"' : '' ?>><span class="chip"><?= icon($ic, 18) ?></span> <?= e($label) ?><?php if (!empty($new[$k])): ?><em><?= $new[$k] ?><span class="sr"> new</span></em><?php endif ?></a></li>
<?php endforeach ?></ul><?= $head !== '' ? '</details>' : '' ?>
<?php endforeach ?>
<form method="post" action="/admin/logout"><?= Csrf::field() ?><button class="c-rose"><span class="chip"><?= icon('logout', 18) ?></span> Log out</button></form></nav>
<main id="main" tabindex="-1" class="c-<?= $tone ?>"><?= View::make('admin/flash') ?><?= $body ?></main></div>
<div class="shade" hidden></div>
<nav class="dock" aria-label="Shortcuts"><?php foreach (['', 'appointments', 'quotations', 'gallery'] as $k): [$label, $ic, , $c] = array_merge(...array_values(A::MENU))[$k]; ?><a class="c-<?= $c ?>" href="/admin<?= $k ? "/$k" : '' ?>"<?= $k === $now ? ' aria-current="page"' : '' ?>><span><?= icon($ic, 22) ?><?php if (!empty($new[$k])): ?><em><?= $new[$k] ?></em><?php endif ?></span> <?= e($label) ?></a><?php endforeach ?>
<button type="button" data-menu aria-expanded="false" aria-controls="side"><span><?= icon('menu', 22) ?></span> Menu</button></nav>
<dialog class="ask" aria-labelledby="ask-t"><h2 id="ask-t">Are you sure?</h2><p></p><div class="row"><button type="button" class="b b-danger" data-yes>Yes, delete</button><button type="button" class="b" data-no>Cancel</button></div></dialog>
<dialog class="picker" aria-labelledby="pick-t"><div class="row spread"><h2 id="pick-t">Choose a picture</h2><button type="button" class="b" data-no>Close</button></div>
<div class="row"><label class="sr" for="pick-q">Search pictures</label><input id="pick-q" type="search" placeholder="Search pictures"><label class="b b-main file">Upload new<input type="file" accept=".jpg,.jpeg,.png,.webp,.ico" multiple></label></div><p class="up-status" role="status"></p><div class="tiles"></div><div class="row"><button type="button" class="b" data-more hidden>Show more</button><button type="button" class="b b-main" data-done hidden>Use the chosen pictures</button></div></dialog>
</body></html>
