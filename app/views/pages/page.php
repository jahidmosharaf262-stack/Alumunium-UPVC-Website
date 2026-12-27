<?php component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro']]) ?>
<section class="sec"><div class="wrap <?= $page['image_id'] ? 'split top-align' : '' ?>">
  <div class="prose"><?= $page['content'] ?></div>
  <?php if ($page['image_id']): ?><div class="offset"><?= picture((int) $page['image_id'], $page['title'], 'window', '(max-width: 900px) 100vw, 560px') ?></div><?php endif ?>
</div></section>
<?php component('cta');
