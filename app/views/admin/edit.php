<?php
use App\Core\{Auth, Csrf, View};
$action ??= "/admin/$key/save" . ($id ? "/$id" : '');
$parent = $r['parent'] ?? ["/admin/$key", $r['name'] ?? '']; ?>
<p class="back"><a href="<?= e($back) ?>"><?= e($parent[1]) ?></a></p>
<div class="row spread"><h1><?= e($title) ?></h1><div class="row"><?php if (in_array($key, ['services', 'pages'], true) && $id): ?><a class="b" href="/admin/arabic/edit/<?= $key ?>-<?= (int) $id ?>">Arabic text</a><?php endif ?><?php if (!empty($r['slug']) && $id && ($v['status'] ?? '') === 'published'): ?><a class="b" href="/<?= e($v['slug']) ?>" target="_blank">View page</a><?php endif ?><?php if (!empty($r['slug']) && $id && Auth::isAdmin()): ?><a class="b" href="/admin/seo/<?= $key ?>/<?= (int) $id ?>">Title and description for Google</a><?php endif ?></div></div>
<?php if ($key === 'home' && !empty($r['help'])): ?><p class="help"><?= e($r['help']) ?></p><?php endif ?>
<?php if ($errors): ?><p class="msg msg-error" role="alert">Nothing was saved yet. Please check the boxes marked in red.</p><?php endif ?>
<form method="post" action="<?= e($action) ?>" class="panel ed" data-dirty><?= Csrf::field() ?>
<?php foreach ($r['fields'] as $n => $f) { echo View::make('admin/field', ['n' => $n, 'f' => $f, 'value' => $v[$n] ?? '', 'error' => $errors[$n] ?? '']); } ?>
<div class="save"><button class="b b-main b-big">Save</button><?php if (!empty($r['preview'])): ?><button class="b b-big" formaction="/admin/<?= $key ?>/preview<?= $id ? "/$id" : '' ?>" formtarget="_blank" formnovalidate>Preview</button><?php endif ?><a class="b b-big" href="<?= e($back) ?>">Cancel</a></div></form>
