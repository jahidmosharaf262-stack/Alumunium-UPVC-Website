<?php $first = $t ? explode(' ', $t['name'])[0] : ''; ?>
<section class="sec thanks"><div class="wrap"><span class="thanks-i"><?= icon('check', 44) ?></span>
  <h1><?= e($first !== '' ? t('Thank you, {name}.', ['name' => $first]) : t('Thank you.')) ?></h1>
  <p class="lead"><?= e(t(($t['type'] ?? '') === 'appointment' ? 'We have received your appointment request. We will contact you to confirm the day and time.' : 'We have received your request. We will contact you by phone or WhatsApp.')) ?></p>
  <p class="btns"><a class="btn btn-lg btn-wa" href="<?= e(wa_link('', $t['whatsapp'] ?? null)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 22) ?> <?= e(t('Continue on WhatsApp')) ?></a> <a class="btn btn-lg btn-dark" href="/"><?= e(t('Back to the home page')) ?></a></p>
  <p><?= strtr(e(t('Your details are already saved. WhatsApp is optional, and useful if you want to send photos. For urgent help call {phone}.')), ['{phone}' => '<a href="' . e(tel_link()) . '">' . e(setting('phone')) . '</a>']) ?></p>
</div></section>
