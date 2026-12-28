<?php
use App\Models\{Home, Media, Pages, Services};
/** @var array $s */
$works = json_list($s['works']);
$benefits = json_list($s['benefits']);
$faq = json_list($s['faq']);
$photos = array_values(array_filter(array_map('intval', json_list($s['gallery'])), static fn($i) => $i && Media::get($i)));
$names = $photos ? array_column(\App\Core\Database::all('SELECT media_id, caption FROM gallery_items WHERE deleted_at IS NULL AND media_id IN (' . implode(',', $photos) . ')'), 'caption', 'media_id') : [];
// The sample pictures the website came with. Once a real photo replaces one, it has another file name.
$samples = array_filter($photos, static fn($i) => str_starts_with((string) Media::get($i)['original_name'], 'sample-'));
$related = Services::pick(json_list($s['related']));
$steps = Home::data('steps');
$main = $s['image_id'] ? Media::get((int) $s['image_id']) : null;
component('banner', ['title' => $title, 'crumbs' => $crumbs, 'photo' => $s['banner_id'] ?? null]) ?>
<div class="sec"><div class="wrap side-by">
  <div class="sheet">
    <h2 class="bar"><?= e($s['card_text'] ?: $s['title']) ?></h2>
    <div class="sheet-pic<?= $main && $main['height'] > $main['width'] ? ' tall' : '' ?>"><?= picture((int) $s['image_id'], $s['title'], $s['drawing'], '(max-width: 900px) 100vw, 820px', true) ?></div>
    <div class="prose"><?= $s['intro'] ?></div>
    <?php if ($works): ?><h2 class="bar"><?= e(t('What we do')) ?></h2><ul class="ticks"><?php foreach ($works as $w): ?><li><?= icon('check', 20) ?><span><?= e($w) ?></span></li><?php endforeach ?></ul><?php endif ?>
    <?php if ($benefits): ?><h2 class="bar"><?= e(t('Benefits')) ?></h2><dl class="bens"><?php foreach ($benefits as $b): ?><div><dt><?= e($b['title'] ?? '') ?></dt><dd><?= e($b['text'] ?? '') ?></dd></div><?php endforeach ?></dl><?php endif ?>
    <h2 class="bar"><?= e(t('Photos of this service')) ?></h2>
    <?php if ($photos): component('gallery-grid', ['items' => array_map(static fn($i) => ['media_id' => $i, 'caption' => $names[$i] ?? '', 'alt' => ''], $photos)]);
      if ($samples): ?><p class="note"><?= e(t('Some images are samples. Ask us for photos of our finished work.')) ?></p><?php endif;
    else: ?><p><?= strtr(e(t('Photos coming soon. See more work in our {link}gallery{/link}.')), ['{link}' => '<a href="' . e(Pages::url('gallery')) . '">', '{/link}' => '</a>']) ?></p><?php endif ?>
    <h2 class="bar"><?= e($steps['heading'] ?? t('How It Works')) ?></h2>
    <ol class="ticks nums"><?php foreach ($steps['items'] ?? [] as $i): ?><li><span><b><?= e($i['title'] ?? '') ?>.</b> <?= e($i['text'] ?? '') ?></span></li><?php endforeach ?></ol>
    <?php if ($faq): ?><h2 class="bar"><?= e(t('Questions and answers')) ?></h2><div class="acc"><?php foreach ($faq as $i => $f): ?><details name="faq"<?= $i ? '' : ' open' ?>><summary><h3><?= e($f['q'] ?? '') ?></h3><?= icon('down', 18) ?></summary><p><?= text_br($f['a'] ?? '') ?></p></details><?php endforeach ?></div><?php endif ?>
  </div>
  <?php component('service-aside', ['current' => (int) $s['id']]) ?>
</div></div>
<?php if ($related) { component('services', ['list' => $related, 'data' => ['heading' => t('Related services')]]); }
component('cta', ['service' => $s['title']]);
