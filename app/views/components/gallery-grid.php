<?php
use App\Models\Media;
/** @var array $items [media_id, caption, alt, category_id] */
$sizes ??= '(max-width: 700px) 60vw, 400px';
// --r is the shape of the photo (width / height), so every photo is shown whole and each row has one height.
?>
<ul class="grid" data-lightbox>
<?php foreach ($items as $i): $m = Media::get((int) $i['media_id']); if (!$m) { continue; } $alt = $i['alt'] ?: ($m['alt'] ?: $i['caption']); ?>
  <li data-cat="<?= (int) ($i['category_id'] ?? 0) ?>" style="--r:<?= round($m['width'] / max(1, $m['height']), 4) ?>"><a href="<?= e(Media::url($m)) ?>" data-caption="<?= e($i['caption']) ?>"><?= picture((int) $m['id'], $i['caption'], 'window', $sizes, false, $alt) ?><?php if ($i['caption'] !== ''): ?><span class="cap" aria-hidden="true"><?= e($i['caption']) ?></span><?php endif ?></a></li>
<?php endforeach ?>
</ul>
