<div class="row spread"><h1>Arabic text</h1><a class="b" href="/ar" target="_blank">View the Arabic website</a></div>
<p class="help">The Arabic website uses the photos, services and phone numbers of the English one. Only the words are changed here. A text without Arabic is shown in English.</p>
<ul class="items"><?php foreach ($rows as $k => $r): ?><li><div class="it"><a href="/admin/arabic/edit/<?= e($k) ?>"><b><?= e($r['name']) ?></b></a>
<?php if ($r['missing']): ?><span class="tag t-draft"><?= $r['missing'] ?> without Arabic</span><?php endif ?><?php if ($r['check']): ?><span class="tag t-draft"><?= $r['check'] ?> to check</span><?php endif ?><small><?= count($r['texts']) ?> texts</small></div>
<div class="acts"><a class="b" href="<?= e($r['view']) ?>" target="_blank">View</a><a class="b" href="/admin/arabic/edit/<?= e($k) ?>">Edit</a></div></li><?php endforeach ?></ul>
