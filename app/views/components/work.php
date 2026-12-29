<?php
use App\Core\{Database as DB, Lang};
use App\Models\{Media, Menus};
/** Photos of finished work on the home page. With six photos of which two are upright, those two take two rows. */
$ids = array_values(array_filter(array_map('intval', $data['photos'] ?? []), static fn($i) => $i && Media::get($i)));
if (!$ids) { return; }
$rows = DB::all('SELECT media_id, caption FROM gallery_items WHERE deleted_at IS NULL AND media_id IN (' . implode(',', $ids) . ')');
$names = array_column(Lang::rows($rows), 'caption', 'media_id');
$works = array_column($rows, 'caption', 'media_id'); // in English, for the statistics
$tall = array_filter($ids, static fn($i) => Media::get($i)['height'] > 1.15 * Media::get($i)['width']);
$mix = count($ids) === 6 && count($tall) === 2;
?>
<section class="sec work"><div class="wrap">
  <h2 class="bar big"><?= e($data['heading'] ?? '') ?></h2>
  <?php if ($data['text'] ?? ''): ?><p class="row-t"><?= e($data['text']) ?></p><?php endif ?>
  <ul class="works<?= $mix ? ' mix' : '' ?>" data-lightbox><?php foreach ($ids as $i): $c = $names[$i] ?? ''; ?>
    <li<?= $mix && in_array($i, $tall, true) ? ' class="tall"' : '' ?>><a href="<?= e(Media::url(Media::get($i))) ?>" data-caption="<?= e($c) ?>" data-work="<?= e($works[$i] ?? '') ?>"><?= picture($i, $c, 'window', '(max-width: 700px) 50vw, 380px') ?><?php if ($c !== ''): ?><span class="cap" aria-hidden="true"><?= e($c) ?></span><?php endif ?></a></li><?php endforeach ?>
  </ul>
  <?php if (($data['button_text'] ?? '') !== ''): ?><p class="btns"><a class="btn btn-lg" href="<?= e(Menus::href($data['button_url'] ?? '/gallery')) ?>"><?= e($data['button_text']) ?> <?= icon('right', 18) ?></a></p><?php endif ?>
</div></section>
