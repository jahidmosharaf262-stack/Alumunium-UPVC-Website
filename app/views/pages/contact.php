<?php component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro']]) ?>
<section class="sec"><div class="wrap talk">
  <div class="talk-a"><h2 class="bar">Talk to us</h2><?php if ($page['content'] !== ''): ?><div class="prose"><?= $page['content'] ?></div><?php endif ?><?php component('contact-list', ['all' => true]) ?></div>
  <?php component('form', ['form' => 'enquiry', 'heading' => 'Send us your enquiry', 'text' => 'We reply by phone or WhatsApp.']) ?>
</div></section>
<?php if ($map = setting('map_url')): ?><section class="map" aria-label="Map"><h2 class="sr">Map of <?= e(setting('address')) ?></h2><iframe src="<?= e($map) ?>" title="Map of <?= e(setting('address')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></section><?php endif ?>
