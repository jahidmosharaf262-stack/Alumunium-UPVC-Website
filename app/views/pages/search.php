<?php
use App\Models\Services;
/** @var string $q  @var array $found */
$n = count($found);
component('banner', ['title' => 'Search', 'crumbs' => [['Search', '/search']]]) ?>
<section class="sec"><div class="wrap find-page">
  <?php component('search-form', ['id' => 'q-page', 'q' => $q]) ?>
  <?php if ($q !== ''): ?>
  <h2 class="bar" data-found-title><?= $n ? $n . ($n === 1 ? ' result' : ' results') . ' for' : 'Nothing found for' ?> “<?= e($q) ?>”</h2>
  <?php if (!$n): ?><p>Try another word, or <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">ask us on WhatsApp</a>. You can also choose a service below.</p><?php endif ?>
  <?php else: ?><h2 class="bar" data-found-title>Our services</h2><?php endif ?>
  <ul class="found"><?php foreach ($n ? $found : array_map(static fn($s) => ['title' => $s['title'], 'url' => '/' . $s['slug'], 'text' => $s['card_text']], Services::live()) as $r): ?><li><a href="<?= e($r['url']) ?>"><?= icon('right', 18) ?><span><b><?= e($r['title']) ?></b><?= e($r['text']) ?></span></a></li><?php endforeach ?></ul>
</div></section>
<?php component('cta');
