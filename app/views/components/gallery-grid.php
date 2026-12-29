<?php
use App\Models\Media;
/** @var array $items [media_id, caption, alt, category_id] */
$sizes ??= '(max-width: 700px) 60vw, 400px';
// --r is the shape of the photo (width / height), so every photo is shown whole and each row has one height.
$photos = [];
foreach (App\Core\Lang::rows($items) as $k => $i) {
    if ($m = Media::get((int) $i['media_id'])) { $photos[] = [$i, $m, round($m['width'] / max(1, $m['height']), 4), $items[$k]['caption']]; }
}
// --p is the share of the row a photo gets when a phone shows them in pairs. With an odd number the first one stands alone.
$odd = count($photos) % 2;
?>
<ul class="grid" data-lightbox>
<?php foreach ($photos as $n => [$i, $m, $r, $name]): $pair = $odd && $n === 0 ? null : $photos[(($n - $odd) ^ 1) + $odd][2]; $alt = $i['alt'] ?: ($m['alt'] ?: $i['caption']); ?>
  <li data-cat="<?= (int) ($i['category_id'] ?? 0) ?>" style="--r:<?= $r ?><?= $pair ? ';--p:' . round($r / ($r + $pair), 4) : '' ?>"><a href="<?= e(Media::url($m)) ?>" data-caption="<?= e($i['caption']) ?>"<?php if (!str_starts_with((string) $m['original_name'], 'sample-')): ?> data-work="<?= e($name) ?>"<?php endif ?>><?= picture((int) $m['id'], $i['caption'], 'window', $pair ? $sizes : str_replace('60vw', '100vw', $sizes), false, $alt) ?><?php if ($i['caption'] !== ''): ?><span class="cap" aria-hidden="true"><?= e($i['caption']) ?></span><?php endif ?></a></li>
<?php endforeach ?>
</ul>
