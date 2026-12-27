<?php /** @var bool $quote  true shows the quotation button in place of the call button */
$quote ??= false; $service ??= ''; $data ??= App\Models\Home::data('cta'); ?>
<section class="cta"><div class="wrap">
  <div><h2><?= e($data['heading'] ?? '') ?></h2><p><?= e($data['text'] ?? '') ?></p></div>
  <p class="btns"><?php if ($quote): ?><a class="btn btn-out" href="<?= e(App\Models\Pages::url('quote')) ?>"><?= e(t('Get free quotation')) ?> <?= icon('right', 18) ?></a><?php else: ?><a class="btn btn-out" href="<?= e(tel_link()) ?>"><?= e(t('Call now')) ?> <?= icon('right', 18) ?></a><?php endif ?>
  <a class="btn btn-out btn-out2" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener"><?= e(t('WhatsApp us')) ?> <?= icon('right', 18) ?></a></p>
</div></section>
