<?php
use App\Models\Services;
$list ??= isset($data['ids']) ? Services::pick($data['ids']) : Services::live();
if (!$list) { return; }
?>
<section class="sec row-sec"><div class="wrap" data-row data-auto>
  <div class="row-h"><h2 class="bar big"><?= e($data['heading'] ?? t('Our Services')) ?></h2>
    <p class="arrows"><button type="button" data-back aria-label="<?= e(t('Previous services')) ?>"><?= icon('left', 20) ?></button><button type="button" data-more aria-label="<?= e(t('More services')) ?>"><?= icon('right', 20) ?></button></p></div>
  <?php if ($data['text'] ?? ''): ?><p class="row-t"><?= e($data['text']) ?></p><?php endif ?>
  <ul class="row" tabindex="0" aria-label="<?= e($data['heading'] ?? t('Our Services')) ?>"><?php foreach ($list as $s): ?><li><?php component('service-card', ['s' => $s]) ?></li><?php endforeach ?></ul>
</div></section>
