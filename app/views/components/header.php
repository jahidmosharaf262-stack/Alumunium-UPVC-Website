<?php
use App\Models\{Menus, Pages, Services};
/** @var string $path */
$cur = static fn(string $url) => $url === $path ? ' aria-current="page"' : '';
?>
<?php if ($t = setting('strip_text')): ?><p class="tip"><?= e($t) ?> <?= icon('tools', 20) ?></p>
<?php endif ?>
<header class="top">
  <div class="top-bar"><div class="wrap">
    <?php component('logo') ?>
    <a class="top-info top-tel" href="<?= e(tel_link()) ?>"><?= icon('phone', 20) ?><span><?= e(setting('phone')) ?></span></a>
    <a class="top-info" href="mailto:<?= e(setting('email')) ?>"><?= icon('mail', 20) ?><span><?= e(setting('email')) ?></span></a>
    <p class="top-info"><?= icon('clock', 20) ?><span><?= e(setting('hours')) ?></span></p>
    <?php // The same page in the other language
    $other = $path === '/404' ? '/' : $path;
    if (App\Core\Lang::ar()): ?><a class="lang" hreflang="en" href="<?= e($other) ?>" lang="en" dir="ltr"><span>English</span><abbr title="English">EN</abbr></a>
    <?php else: ?><a class="lang" hreflang="ar" href="<?= e(rtrim('/ar' . $other, '/')) ?>" lang="ar" dir="rtl"><span>العربية</span><abbr title="العربية">ع</abbr></a>
    <?php endif ?>
    <a class="find-btn" href="/search" aria-controls="find"><?= icon('search', 26) ?><span class="sr"><?= e(t('Search')) ?></span></a>
    <button class="burger" type="button" aria-expanded="false" aria-controls="nav"><svg class="icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg><span class="sr"><?= e(t('Menu')) ?></span></button>
  </div></div>
  <div class="find" id="find" hidden><div class="wrap"><?php component('search-form', ['id' => 'q-top', 'q' => '']) ?></div></div>
</header>
<nav class="nav" id="nav" aria-label="<?= e(t('Main menu')) ?>"><div class="wrap">
  <ul class="menu">
  <?php foreach (Menus::live('header') as $m): ?>
    <?php if ($m['kind'] === 'services'): $groups = Services::grouped(); ?>
    <li class="has-sub">
      <button type="button" class="sub-btn" aria-expanded="false" aria-controls="sub-services"><?= e($m['label']) ?> <?= icon('down', 16) ?></button>
      <div class="sub" id="sub-services"><div class="sub-in">
      <?php foreach ($groups as $g => $list): ?>
        <div><p class="sub-h"><?= e($g) ?></p><ul>
        <?php foreach ($list as $s): ?><li><a href="/<?= e($s['slug']) ?>"<?= $cur('/' . $s['slug']) ?>><?= e(Services::label($s)) ?></a></li>
        <?php endforeach ?></ul></div>
      <?php endforeach ?>
      <?php if ($extra = Menus::live('services')): ?><div><p class="sub-h"><?= e(t('More')) ?></p><ul>
        <?php foreach ($extra as $x): ?><li><a href="<?= e(Menus::href($x['url'])) ?>"><?= e($x['label']) ?></a></li><?php endforeach ?></ul></div>
      <?php endif ?>
      </div></div>
    </li>
    <?php elseif ($m['kind'] === 'button'): ?>
    <li class="menu-cta"><a href="<?= e(Menus::href($m['url'])) ?>"<?= $cur($m['url']) ?>><?= e($m['label']) ?></a></li>
    <?php else: ?>
    <li><a href="<?= e(Menus::href($m['url'])) ?>"<?= $cur($m['url']) ?>><?= e($m['label']) ?></a></li>
    <?php endif ?>
  <?php endforeach ?>
  </ul>
</div></nav>
