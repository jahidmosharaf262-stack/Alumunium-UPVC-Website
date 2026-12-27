<?php
use App\Models\Services;
/** @var string $q  @var array $found */
$n = count($found);
component('banner', ['title' => t('Search'), 'crumbs' => [[t('Search'), '/search']]]) ?>
<section class="sec"><div class="wrap find-page">
  <?php component('search-form', ['id' => 'q-page', 'q' => $q]) ?>
  <?php if ($q !== ''): ?>
  <h2 class="bar" data-found-title><?= e(t($n === 0 ? 'Nothing found for “{q}”' : ($n === 1 ? '1 result for “{q}”' : '{n} results for “{q}”'), ['n' => $n, 'q' => $q])) ?></h2>
  <?php if (!$n): ?><p><?= strtr(e(t('Try another word, or {link}ask us on WhatsApp{/link}. You can also choose a service below.')), ['{link}' => '<a href="' . e(wa_link()) . '" target="_blank" rel="noopener">', '{/link}' => '</a>']) ?></p><?php endif ?>
  <?php else: ?><h2 class="bar" data-found-title><?= e(t('Our services')) ?></h2><?php endif ?>
  <ul class="found"><?php foreach ($n ? $found : array_map(static fn($s) => ['title' => $s['title'], 'url' => '/' . $s['slug'], 'text' => $s['card_text']], Services::live()) as $r): ?><li><a href="<?= e($r['url']) ?>"><?= icon('right', 18) ?><span><b><?= e($r['title']) ?></b><?= e($r['text']) ?></span></a></li><?php endforeach ?></ul>
</div></section>
<?php component('cta');
