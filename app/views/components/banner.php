<?php /** @var string $title @var array $crumbs */ ?>
<section class="banner"><div class="wrap">
  <h1><?= e($title) ?></h1>
  <nav aria-label="<?= e(t('Breadcrumb')) ?>"><ol class="crumbs"><li><a href="/"><?= e(t('Home')) ?></a></li><?php foreach ($crumbs as [$n, $u]): ?><li aria-current="page"><?= e($n) ?></li><?php endforeach ?></ol></nav>
  <?php if ($intro ?? ''): ?><p><?= e($intro) ?></p><?php endif ?>
</div></section>
