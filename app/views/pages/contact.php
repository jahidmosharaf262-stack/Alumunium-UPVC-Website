<?php component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro'], 'photo' => $page['banner_id'] ?? null]) ?>
<section class="sec"><div class="wrap talk">
  <div class="talk-a"><h2 class="bar"><?= e(t('Talk to us')) ?></h2><?php if ($page['content'] !== ''): ?><div class="prose"><?= $page['content'] ?></div><?php endif ?><?php component('contact-list', ['all' => true]) ?></div>
  <?php component('form', ['form' => 'enquiry', 'heading' => t('Send us your enquiry'), 'text' => t('We reply by phone or WhatsApp.')]) ?>
</div></section>
<?php if ($map = setting('map_url')): ?><section class="map" aria-label="<?= e(t('Map')) ?>"><h2 class="sr"><?= e(t('Map of {place}', ['place' => setting('address')])) ?></h2><iframe src="<?= e($map) ?>" title="<?= e(t('Map of {place}', ['place' => setting('address')])) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></section><?php endif ?>
