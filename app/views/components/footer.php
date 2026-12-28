<?php
use App\Models\{Menus, Services};
?>
<footer class="foot"><div class="wrap foot-grid">
  <div><?php component('logo') ?>
    <p><?= e(setting('footer_text')) ?></p>
    <ul class="social">
      <?php if ($u = setting('facebook')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('facebook', 22) ?><span class="sr"><?= e(t('Facebook')) ?></span></a></li><?php endif ?>
      <?php if ($u = setting('instagram')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('instagram', 22) ?><span class="sr"><?= e(t('Instagram')) ?></span></a></li><?php endif ?>
      <?php if ($u = setting('whatsapp_catalogue')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('catalogue', 22) ?><span class="sr"><?= e(t('WhatsApp catalogue')) ?></span></a></li><?php endif ?>
    </ul>
  </div>
  <nav aria-label="<?= e(t('Our menus')) ?>"><h2><?= e(t('Our Menus')) ?></h2><ul><?php foreach (Menus::live('footer') as $m): ?><li><a href="<?= e(Menus::href($m['url'])) ?>"><?= e($m['label']) ?></a></li><?php endforeach ?></ul></nav>
  <div><h2><?= e(t('Get in Touch with us')) ?></h2><ul class="reach">
    <li><a href="<?= e(tel_link()) ?>"><?= icon('phone', 20) ?><span><small><?= e(t('Phone')) ?></small><?= e(setting('phone')) ?></span></a></li>
    <?php if ($t = setting('emergency_text')): ?><li><a class="reach-now" href="<?= e(tel_link()) ?>"><?= icon('tools', 20) ?><span><small><?= e($t) ?></small><?= e(setting('phone')) ?></span></a></li><?php endif ?>
    <li><a class="reach-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 20) ?><span><small><?= e(t('WhatsApp')) ?></small><?= e(t('Send a message')) ?></span></a></li>
    <li><a href="mailto:<?= e(setting('email')) ?>"><?= icon('mail', 20) ?><span><small><?= e(t('Email')) ?></small><?= e(setting('email')) ?></span></a></li>
    <li><div><?= icon('pin', 20) ?><span><small><?= e(t('Address')) ?></small><?= e(setting('address')) ?></span></div></li>
    <li><div><?= icon('clock', 20) ?><span><small><?= e(t('Working hours')) ?></small><?= e(setting('hours')) ?></span></div></li>
  </ul></div>
  <nav class="foot-s" aria-label="<?= e(t('Services')) ?>"><h2><?= e(t('Services')) ?></h2><ul><?php foreach (Services::live() as $s): ?><li><a href="/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a></li><?php endforeach ?></ul></nav>
</div>
<div class="foot-end"><div class="wrap">© <?= date('Y') ?> <?= e(setting('business_name')) ?>. <span><?= e(t('All rights reserved.')) ?></span></div></div>
</footer>
