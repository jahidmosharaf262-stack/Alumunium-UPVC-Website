<?php
use App\Models\Services;
/** @var int $current  the service being shown, or 0 */
$current = (int) ($current ?? 0);
?>
<aside class="aside">
  <nav aria-label="<?= e(t('All services')) ?>"><h2 class="bar"><?= e(t('Choose the service you need')) ?></h2>
    <ul class="svc"><?php foreach (Services::live() as $x): ?><li><a href="/<?= e($x['slug']) ?>"<?= (int) $x['id'] === $current ? ' aria-current="page"' : '' ?>><?= icon('right', 14) ?><?= e($x['title']) ?></a></li><?php endforeach ?></ul></nav>
  <?php component('form', ['form' => 'enquiry', 'heading' => t('Get free quotation'), 'selected' => $current]) ?>
</aside>
