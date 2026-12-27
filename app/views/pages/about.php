<?php
use App\Models\{Home, Services};
component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro'], 'photo' => $page['banner_id'] ?? null]) ?>
<section class="sec"><div class="wrap split top-align">
  <div class="prose"><?= $page['content'] ?></div>
  <div class="pic"><?= picture((int) $page['image_id'], $page['title'], 'glass-partition', '(max-width: 900px) 100vw, 560px') ?></div>
</div></section>
<?php component('services', ['data' => ['heading' => t('What we do'), 'text' => t('Each service has its own page with details and answers to common questions.')]]);
component('why', ['data' => Home::data('why')]);
component('cta');
