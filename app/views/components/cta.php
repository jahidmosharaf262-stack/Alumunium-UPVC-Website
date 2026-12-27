<?php /** @var bool $quote  true shows the quotation button in place of the call button */
$quote ??= false; $service ??= ''; $data ??= App\Models\Home::data('cta'); ?>
<section class="cta"><div class="wrap">
  <div><h2><?= e($data['heading'] ?? '') ?></h2><p><?= e($data['text'] ?? '') ?></p></div>
  <p class="btns"><?php if ($quote): ?><a class="btn btn-lg" href="<?= e(App\Models\Pages::url('quote')) ?>"><?= e(t('Get free quotation')) ?> <?= icon('right', 18) ?></a><?php else: ?><a class="btn btn-lg" href="<?= e(tel_link()) ?>"><?= icon('phone', 20) ?> <?= e(t('Call now')) ?></a><?php endif ?>
  <a class="btn btn-lg btn-wa" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 22) ?> <?= e(t('WhatsApp us')) ?></a></p>
</div></section>
