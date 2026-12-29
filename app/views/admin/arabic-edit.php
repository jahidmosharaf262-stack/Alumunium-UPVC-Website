<?php use App\Core\{Csrf, Lang}; ?>
<p class="back"><a href="/admin/arabic">Arabic text</a></p>
<div class="row spread"><h1><?= e($title) ?></h1><a class="b" href="<?= e($p['view']) ?>" target="_blank">View in Arabic</a></div>
<p class="help">The English text is shown above each box. Leave words in curly brackets such as {name} as they are. An empty box brings back the starting translation.</p>
<form method="post" action="/admin/arabic/save/<?= e($key) ?>" class="panel ed" data-dirty><?= Csrf::field() ?>
<?php foreach ($p['texts'] as $id => $x): $now = Lang::find($x['en']); ?>
<div class="fld<?= $now['check'] ? ' bad' : '' ?>"><label for="a-<?= $id ?>"<?= $x['label'] === '' ? ' lang="en" dir="ltr" translate="no"' : '' ?>><?= e($x['label'] ?: $x['en']) ?></label>
<?php if ($x['label'] !== ''): ?><div class="en" lang="en" dir="ltr" translate="no"><?= $x['type'] === 'html' ? $x['en'] : text_br($x['en']) ?></div><?php endif ?>
<?php if ($now['check']): ?><p class="err">The English text was changed. Please check the Arabic text and save.</p><?php endif ?>
<?php if ($x['type'] === 'text' && mb_strlen($x['en']) < 90): ?><input id="a-<?= $id ?>" name="ar[<?= $id ?>]" lang="ar" dir="rtl" value="<?= e($now['ar']) ?>">
<?php else: ?><textarea id="a-<?= $id ?>" name="ar[<?= $id ?>]" lang="ar" dir="rtl" rows="<?= $x['type'] === 'html' ? 12 : 3 ?>"<?= $x['type'] === 'html' ? ' data-editor' : '' ?>><?= e($now['ar']) ?></textarea>
<?php endif ?></div>
<?php endforeach ?>
<div class="save"><button class="b b-main b-big">Save</button><a class="b b-big" href="/admin/arabic">Cancel</a></div></form>
