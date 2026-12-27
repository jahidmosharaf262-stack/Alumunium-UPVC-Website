<ul class="contacts">
  <li><a href="<?= e(tel_link()) ?>"><?= icon('phone', 26) ?><span><b><?= e(t('Call us')) ?></b><?= e(setting('phone')) ?></span></a></li>
  <li><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 26) ?><span><b><?= e(t('WhatsApp')) ?></b><?= e(t('Send a message or photos')) ?></span></a></li>
  <li><a href="mailto:<?= e(setting('email')) ?>"><?= icon('mail', 26) ?><span><b><?= e(t('Email')) ?></b><?= e(setting('email')) ?></span></a></li>
  <?php if (!empty($all)): ?>
  <?php if ($u = setting('whatsapp_catalogue')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('catalogue', 26) ?><span><b><?= e(t('WhatsApp catalogue')) ?></b><?= e(t('See our catalogue')) ?></span></a></li><?php endif ?>
  <?php if ($u = setting('facebook')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('facebook', 26) ?><span><b><?= e(t('Facebook')) ?></b><?= e(t('Visit our page')) ?></span></a></li><?php endif ?>
  <?php if ($u = setting('instagram')): ?><li><a href="<?= e(safe_url($u)) ?>" target="_blank" rel="noopener"><?= icon('instagram', 26) ?><span><b><?= e(t('Instagram')) ?></b><?= e(t('See our posts')) ?></span></a></li><?php endif ?>
  <?php endif ?>
  <li><div><?= icon('pin', 26) ?><span><b><?= e(t('Address')) ?></b><?= e(setting('address')) ?></span></div></li>
  <li><div><?= icon('clock', 26) ?><span><b><?= e(t('Working hours')) ?></b><?= e(setting('hours')) ?></span></div></li>
</ul>
