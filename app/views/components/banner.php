<?php /** @var string $title @var array $crumbs @var ?int $photo  a work photo shown darkened behind the heading */
$photo = App\Models\Media::get((int) ($photo ?? 0)) ? (int) $photo : 0; ?>
<section class="banner<?= $photo ? ' has-photo' : '' ?>"><?php if ($photo): ?><div class="banner-bg" aria-hidden="true"><?= picture($photo, '', '', '100vw', true) ?></div><?php endif ?><div class="wrap">
  <h1><?= e($title) ?></h1>
  <nav aria-label="<?= e(t('Breadcrumb')) ?>"><ol class="crumbs"><li><a href="/"><?= e(t('Home')) ?></a></li><?php foreach ($crumbs as [$n, $u]): ?><li aria-current="page"><?= e($n) ?></li><?php endforeach ?></ol></nav>
  <?php if ($intro ?? ''): ?><p><?= e($intro) ?></p><?php endif ?>
</div></section>
