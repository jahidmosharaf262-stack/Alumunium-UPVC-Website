<div class="tabs" role="group" aria-label="<?= e(t('Quick contact')) ?>">
  <a href="<?= e(tel_link()) ?>"><?= icon('phone', 18) ?> <?= e(t('Call Now')) ?></a>
  <a href="<?= e(App\Models\Pages::url('appointment')) ?>"><?= icon('calendar', 18) ?> <?= e(t('Appointment')) ?></a>
</div>
<a class="wa-pill" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 24) ?> <?= e(t('WhatsApp')) ?></a>
<button class="to-top" type="button" hidden><?= icon('up', 24) ?><span class="sr"><?= e(t('Back to top')) ?></span></button>
<div class="float" role="group" aria-label="<?= e(t('Call or WhatsApp')) ?>">
  <a class="float-call" href="<?= e(tel_link()) ?>"><?= icon('phone', 24) ?> <?= e(t('Call')) ?></a>
  <a class="float-wa" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 26) ?> <?= e(t('WhatsApp')) ?></a>
</div>
