<?php
use App\Models\{Menus, Services};
?>
<footer class="foot"><div class="wrap foot-grid">
  <div><?php component('logo') ?>
    <p><?= e(setting('footer_text')) ?></p>
    <ul class="social">
      <?php if ($u = setting('facebook')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('facebook', 22) ?><span class="sr">Facebook</span></a></li><?php endif ?>
      <?php if ($u = setting('instagram')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('instagram', 22) ?><span class="sr">Instagram</span></a></li><?php endif ?>
      <?php if ($u = setting('whatsapp_catalogue')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('catalogue', 22) ?><span class="sr">WhatsApp catalogue</span></a></li><?php endif ?>
    </ul>
  </div>
  <nav aria-label="Our menus"><h2>Our Menus</h2><ul><?php foreach (Menus::live('footer') as $m): ?><li><a href="<?= e(Menus::href($m['url'])) ?>"><?= e($m['label']) ?></a></li><?php endforeach ?></ul></nav>
  <div><h2>Get in Touch with us</h2><ul>
    <li>Address: <?= e(setting('address')) ?></li>
    <li>Phone: <a href="<?= e(tel_link()) ?>"><?= e(setting('phone')) ?></a></li>
    <?php if ($t = setting('emergency_text')): ?><li><?= e($t) ?>: <a href="<?= e(tel_link()) ?>"><?= e(setting('phone')) ?></a></li><?php endif ?>
    <li>WhatsApp: <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">send a message</a></li>
    <li>Email: <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
    <li><?= e(setting('hours')) ?></li>
  </ul></div>
  <?php component('form', ['form' => 'short', 'heading' => setting('footer_form')]) ?>
  <nav class="foot-s" aria-label="Services"><h2>Services</h2><ul><?php foreach (Services::live() as $s): ?><li><a href="/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a></li><?php endforeach ?></ul></nav>
</div>
<div class="foot-end"><div class="wrap">© <?= date('Y') ?> <?= e(setting('business_name')) ?>. All rights reserved.</div></div>
</footer>
