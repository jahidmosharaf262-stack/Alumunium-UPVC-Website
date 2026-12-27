<?php /** @var array $s */ $h ??= 'h3'; ?>
<article class="card">
  <div class="offset"><?= picture((int) $s['image_id'], $s['title'], $s['drawing'], '(max-width: 640px) 100vw, (max-width: 1000px) 50vw, 360px') ?></div>
  <<?= $h ?>><a href="/<?= e($s['slug']) ?>"><?= e($s['title']) ?><?= icon('right', 18) ?></a></<?= $h ?>>
  <p><?= e($s['card_text']) ?></p>
</article>
