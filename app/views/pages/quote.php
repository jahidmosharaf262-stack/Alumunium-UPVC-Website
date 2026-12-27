<?php component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro'], 'photo' => $page['banner_id'] ?? null]) ?>
<section class="sec"><div class="wrap split top-align form-first">
  <?php component('form', ['form' => $form ?? 'enquiry', 'heading' => $heading ?? t('Tell us about the work'), 'text' => $text ?? t('Prices are given after you share the details or measurements.')]) ?>
  <div class="prose"><?= $page['content'] ?><p class="btns"><a class="btn btn-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 22) ?> <?= e(t('Send photos on WhatsApp')) ?></a> <a class="btn btn-dark" href="<?= e(tel_link()) ?>"><?= icon('phone', 20) ?> <?= e(setting('phone')) ?></a></p></div>
</div></section>
<?php component('steps', ['data' => App\Models\Home::data('steps')]);
