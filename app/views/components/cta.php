<?php $service ??= ''; $data ??= App\Models\Home::data('cta'); ?>
<section class="cta"><div class="wrap">
  <div><h2><?= e($data['heading'] ?? '') ?></h2><p><?= e($data['text'] ?? '') ?></p></div>
  <p class="btns"><a class="btn btn-out" href="<?= e(tel_link()) ?>">Call now <?= icon('right', 18) ?></a>
  <a class="btn btn-out btn-out2" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener">WhatsApp us <?= icon('right', 18) ?></a></p>
</div></section>
