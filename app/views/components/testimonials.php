<?php
use App\Core\Database as DB;
use App\Models\Pages;
$rows ??= App\Core\Lang::rows(DB::all("SELECT * FROM testimonials WHERE status='published' AND deleted_at IS NULL ORDER BY sort, id"));
if (!$rows) { return; }
?>
<section class="clients" data-row><div class="cl-a"><div><p><?= e(t('Clients')) ?></p><h2><?= e($data['heading'] ?? '') ?></h2><p><a href="<?= e(Pages::url('contact')) ?>"><b><?= e(t('Contact Us')) ?></b></a></p></div></div>
  <div class="cl-b"><p class="arrows"><button type="button" data-back aria-label="<?= e(t('Previous review')) ?>"><?= icon('left', 20) ?></button><button type="button" data-more aria-label="<?= e(t('Next review')) ?>"><?= icon('right', 20) ?></button></p>
  <ul class="row one-up" tabindex="0" aria-label="<?= e(t('Reviews')) ?>"><?php foreach ($rows as $r): ?><li><figure><figcaption><b><?= e($r['name']) ?></b><?php if ($r['detail'] !== ''): ?><small><?= e($r['detail']) ?></small><?php endif ?></figcaption><blockquote><?= text_br($r['review']) ?></blockquote></figure></li><?php endforeach ?></ul></div>
</section>
