<?php component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro'], 'photo' => $page['banner_id'] ?? null]) ?>
<section class="sec"><div class="wrap <?= $page['image_id'] ? 'split top-align' : '' ?>">
  <div class="prose"><?= $page['content'] ?></div>
  <?php if ($page['image_id']): ?><div class="pic"><?= picture((int) $page['image_id'], $page['title'], 'window', '(max-width: 900px) 100vw, 560px') ?></div><?php endif ?>
</div></section>
<?php component('cta');
