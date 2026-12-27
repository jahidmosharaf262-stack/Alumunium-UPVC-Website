<?php
use App\Core\Database as DB;
$cats = App\Core\Lang::rows(DB::all('SELECT * FROM gallery_categories ORDER BY sort, id'));
$items = DB::all('SELECT g.* FROM gallery_items g JOIN media m ON m.id=g.media_id AND m.deleted_at IS NULL WHERE g.deleted_at IS NULL ORDER BY g.sort, g.id');
$has = array_column($items, 'category_id', 'category_id');
$filter = setting('gallery_filter') === '1';
component('banner', ['title' => $title, 'crumbs' => $crumbs, 'intro' => $page['intro'], 'photo' => $page['banner_id'] ?? null]) ?>
<div class="sec"><div class="wrap wrap-w">
  <section><h2 class="sr"><?= e(t('Photos')) ?></h2>
    <?php if ($page['content'] !== ''): ?><div class="prose"><?= $page['content'] ?></div><?php endif ?>
    <?php if ($filter): ?><div class="filters" role="group" aria-label="<?= e(t('Show one type of work')) ?>"><button type="button" aria-pressed="true" data-filter=""><?= e(t('All')) ?></button><?php foreach ($cats as $c): ?><button type="button" aria-pressed="false" data-filter="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></button><?php endforeach ?></div>
    <p class="sr" role="status" data-filter-status></p><?php endif ?>
    <?php component('gallery-grid', ['items' => $items, 'sizes' => '(max-width: 700px) 60vw, 480px']) ?>
    <?php if (!$items || ($filter && count($has) < count($cats))): ?>
    <ul class="grid empties"><?php foreach ($cats as $c): if (!isset($has[$c['id']])): ?><li data-cat="<?= (int) $c['id'] ?>"><?= picture(null, $c['name'], $c['drawing']) ?></li><?php endif; endforeach ?></ul>
    <p class="soon"><?= e(t('Photos of our work are coming soon.')) ?></p>
    <?php endif ?>
  </section>
</div></div>
<?php component('cta', ['quote' => true]);
