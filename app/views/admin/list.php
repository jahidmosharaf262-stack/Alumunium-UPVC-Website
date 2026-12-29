<?php use App\Core\Csrf; $cols = $r['columns']; $del = !empty($r['trash']) ? 'It goes to the trash, and you can restore it for 30 days.' : 'This cannot be undone.'; ?>
<?php if (isset($r['parent'])): ?><p class="back"><a href="<?= $r['parent'][0] ?>"><?= $r['parent'][1] ?></a></p><?php endif ?>
<div class="row spread"><h1><?= $title ?></h1><div class="row"><?php foreach ($r['links'] ?? [] as $u => $l): ?><a class="b" href="<?= $u ?>"><?= $l ?></a><?php endforeach ?><?php if (!isset($r['groups'])): ?><a class="b b-main" href="/admin/<?= $key ?>/new"><?= icon('plus', 18) ?> Add a <?= $r['one'] ?></a><?php endif ?></div></div>
<?php if (isset($r['help'])): ?><p class="help"><?= e($r['help']) ?></p><?php endif ?>
<?php foreach ($r['groups'] ?? ['' => ''] as $g => $gname): $set = $g === '' ? $rows : array_filter($rows, static fn($x) => $x[$r['group']] === $g); ?>
<?php if ($gname): ?><div class="row spread sub-h"><h2><?= e($gname) ?></h2><a class="b" href="/admin/<?= $key ?>/new?in=<?= $g ?>"><?= icon('plus', 18) ?> Add a link</a></div><?php endif ?>
<?php if (!$set): ?><p class="panel empty">Nothing here yet.</p><?php continue; endif ?>
<ul class="items"<?= !empty($r['sortable']) ? ' data-sort="/admin/' . $key . '/order"' : '' ?>>
<?php foreach ($set as $x): $id = (int) $x['id']; $name = $x[$r['title']]; ?>
<li data-id="<?= $id ?>"><?php if (!empty($r['sortable'])): ?><span class="mv"><button type="button" data-up aria-label="Move <?= e($name) ?> up"><?= icon('up', 18) ?></button><button type="button" data-down aria-label="Move <?= e($name) ?> down"><?= icon('down', 18) ?></button></span><?php endif ?>
<div class="it"><a href="/admin/<?= $key ?>/edit/<?= $id ?>"<?= in_array($key, ['testimonials', 'redirects'], true) ? ' translate="no"' : '' ?>><b><?= e($name) ?></b></a><?php foreach (array_slice($cols, 1, null, true) as $c => $l): ?>
<?php if ($c === 'status'): ?><span class="tag t-<?= $x[$c] ?>"><?= ucfirst($x[$c]) ?></span><?php elseif ($c === 'visible'): ?><?php if (!$x[$c]): ?><span class="tag t-draft">Hidden</span><?php endif ?><?php elseif ($c === 'slug'): ?><small translate="no" dir="ltr">/<?= e($x[$c]) ?></small><?php elseif ($c === 'to_path'): ?><small>goes to <?= e($x[$c]) ?></small><?php elseif ($x[$c] !== ''): ?><small<?= $key === 'testimonials' ? ' translate="no"' : '' ?>><?= e($x[$c]) ?></small><?php endif ?><?php endforeach ?></div>
<div class="acts"><?php if (!empty($r['slug']) && $x['status'] === 'published'): ?><a class="b" href="/<?= e($x['slug']) ?>" target="_blank">View</a><?php endif ?><a class="b" href="/admin/<?= $key ?>/edit/<?= $id ?>">Edit</a>
<?php if (empty($x['is_system'])): ?><form method="post" action="/admin/<?= $key ?>/delete/<?= $id ?>" data-confirm="Delete &quot;<?= e($name) ?>&quot;? <?= $del ?>"><?= Csrf::field() ?><button class="b b-danger">Delete</button></form><?php endif ?></div></li>
<?php endforeach ?></ul><?php endforeach ?>
