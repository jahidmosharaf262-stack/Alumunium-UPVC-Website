<?php
use App\Models\Media;
/** @var array $items [media_id, caption, alt, category_id] */
?>
<ul class="grid" data-lightbox>
<?php foreach ($items as $i): $m = Media::get((int) $i['media_id']); if (!$m) { continue; } $alt = $i['alt'] ?: ($m['alt'] ?: $i['caption']); ?>
  <li data-cat="<?= (int) ($i['category_id'] ?? 0) ?>"><a href="<?= e(Media::url($m)) ?>" data-caption="<?= e($i['caption']) ?>"><?= picture((int) $m['id'], $i['caption'], 'window', '(max-width: 700px) 50vw, 290px', false, $alt) ?><?php if ($i['caption'] !== ''): ?><span class="cap" aria-hidden="true"><?= e($i['caption']) ?></span><?php endif ?></a></li>
<?php endforeach ?>
</ul>
