<?php
use App\Core\Csrf;
use App\Models\Media;
?>
<div class="row spread"><h1>Logo &amp; pictures</h1><a class="b" href="/admin/media">Media library</a></div>
<p class="help">Every place on the website that shows a picture. Press <b>Change</b> under a picture, choose or upload another one, and then press <b>Save</b> at the bottom.</p>
<nav class="row tabs" aria-label="Parts of this page"><?php foreach ($groups as $g): ?><a href="#<?= slugify($g['name']) ?>"><?= $g['name'] ?></a><?php endforeach ?></nav>
<form method="post" action="/admin/pictures/save" data-dirty><?= Csrf::field() ?>
<?php foreach ($groups as $g): ?><section class="panel c-<?= $g['tone'] ?>" id="<?= slugify($g['name']) ?>"><h2 class="with"><span class="chip"><?= icon($g['icon'], 20) ?></span> <?= $g['name'] ?></h2>
<?php if (!empty($g['slots'])): ?><ul class="slots"><?php foreach ($g['slots'] as $key => $s): $m = $s['id'] ? Media::get($s['id']) : null; ?><li data-image<?= !empty($s['fit']) ? ' class="fit"' : '' ?>><input type="hidden" name="img[<?= e($key) ?>]" value="<?= $m ? (int) $m['id'] : '' ?>"><span class="ph"><?php if ($m): ?><img src="<?= e(Media::thumb($m)) ?>" alt="" loading="lazy"><?php elseif (!empty($s['own'])): ?><img src="<?= $s['own'] ?>" alt="" loading="lazy"><?php else: ?>No picture<?php endif ?></span>
<div class="slot-t"><b><?= e($s['label']) ?></b><small><?= e($s['note']) ?></small></div><div class="row"><button type="button" class="b b-tone" data-choose aria-label="Change: <?= e($s['label']) ?>">Change</button><button type="button" class="b" data-clear aria-label="Remove: <?= e($s['label']) ?>"<?= $m ? '' : ' hidden' ?>>Remove</button></div></li><?php endforeach ?></ul><?php endif ?>
<?php foreach ($g['sets'] ?? [] as $s): ?><div class="set"><div><b><?= e($s['label']) ?></b><small><?= count($s['ids']) ?> <?= count($s['ids']) === 1 ? 'photo' : 'photos' ?></small></div><span class="strip"><?php foreach (array_slice($s['ids'], 0, 6) as $i): if ($m = Media::get((int) $i)): ?><img src="<?= e(Media::thumb($m)) ?>" alt="" loading="lazy"><?php endif; endforeach ?></span><a class="b" href="<?= $s['url'] ?>" aria-label="Change photos: <?= e($s['label']) ?>">Change photos</a></div><?php endforeach ?></section>
<?php endforeach ?>
<div class="save"><button class="b b-main b-big">Save</button></div></form>
