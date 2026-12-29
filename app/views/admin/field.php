<?php
use App\Models\{Media, Services};
/** One box of an admin form. @var string $n @var array $f @var mixed $value @var string $error */
[$type, $label] = $f;
$o = $f[2] ?? [];
$name ??= $n;
$id = 'f-' . trim((string) preg_replace('/\W+/', '-', $name), '-');
$hint = $o['hint'] ?? '';
$error ??= '';
$a = ' id="' . $id . '"' . ($error ? ' aria-invalid="true"' : '') . ($hint || $error ? ' aria-describedby="' . $id . '-h"' : '');
$tile = static fn(array $m) => '<img src="' . e(Media::thumb($m)) . '" alt="' . e($m['alt'] ?: $m['original_name']) . '">';
$group = in_array($type, ['list', 'repeat', 'images', 'services', 'image'], true);
if ($type === 'checkbox'): ?>
<div class="fld chk"><label><input type="checkbox" name="<?= e($name) ?>" value="1"<?= $value ? ' checked' : '' ?>> <span><?= e($label) ?></span></label></div>
<?php return; endif ?>
<<?= $group ? 'fieldset' : 'div' ?> class="fld f-<?= $type ?><?= $error ? ' bad' : '' ?>"><?= $group ? '<legend>' . e($label) . '</legend>' : '<label for="' . $id . '">' . e($label) . (!empty($o['req']) ? ' <span class="req">*</span>' : '') . '</label>' ?>
<?php switch ($type):
case 'textarea': case 'html': ?><textarea<?= $a ?> name="<?= e($name) ?>" rows="<?= $type === 'html' ? 12 : 3 ?>"<?= $type === 'html' ? ' data-editor' : '' ?><?= isset($o['count']) ? ' data-count="' . $o['count'] . '"' : '' ?>><?= e($value) ?></textarea>
<?php break; case 'select': case 'icon': $opts = $type === 'icon' ? $o : (is_callable($o['options']) ? $o['options']() : $o['options']); ?><select<?= $a ?> name="<?= e($name) ?>"><?php foreach ($opts as $k => $l): ?><option value="<?= e($k) ?>"<?= (string) $k === (string) $value ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select>
<?php break; case 'image': $m = $value ? Media::get((int) $value) : null; ?><div class="img1" data-image><input type="hidden" name="<?= e($name) ?>" value="<?= $m ? (int) $m['id'] : '' ?>"><span class="ph"><?= $m ? $tile($m) : 'No picture' ?></span><div class="row"><button type="button" class="b" data-choose>Choose a picture</button><button type="button" class="b" data-clear<?= $m ? '' : ' hidden' ?>>Remove</button></div></div>
<?php break; case 'images': ?><div data-images="<?= e($name) ?>"><ul class="thumbs"><?php foreach ((array) $value as $i): $m = Media::get((int) $i); if ($m): ?><li><input type="hidden" name="<?= e($name) ?>[]" value="<?= (int) $i ?>"><?= $tile($m) ?><span class="tb"><button type="button" data-left aria-label="Move left"><?= icon('left', 16) ?></button><button type="button" data-rm aria-label="Remove"><?= icon('close', 16) ?></button><button type="button" data-right aria-label="Move right"><?= icon('right', 16) ?></button></span></li><?php endif; endforeach ?></ul><button type="button" class="b" data-choose-many>Add pictures</button></div>
<?php break; case 'services': $on = array_map('intval', (array) $value); ?><ul class="rep pick"><?php foreach (Services::choices($on) as $s): if ($s['deleted_at'] !== null): ?><li hidden><input type="hidden" name="<?= e($name) ?>[]" value="<?= (int) $s['id'] ?>"></li><?php continue; endif ?><li><span class="mv"><button type="button" data-up aria-label="Move up"><?= icon('up', 16) ?></button><button type="button" data-down aria-label="Move down"><?= icon('down', 16) ?></button></span><label><input type="checkbox" name="<?= e($name) ?>[]" value="<?= (int) $s['id'] ?>"<?= in_array((int) $s['id'], $on, true) ? ' checked' : '' ?>> <?= e($s['title']) ?><?php if ($s['status'] === 'draft'): ?> <span class="tag t-draft">Draft</span><?php endif ?></label></li><?php endforeach ?></ul>
<?php break; case 'list': case 'repeat':
    $row = static function (string $i, mixed $v) use ($type, $name, $o, $label): void { ?><li><span class="mv"><button type="button" data-up aria-label="Move up"><?= icon('up', 16) ?></button><button type="button" data-down aria-label="Move down"><?= icon('down', 16) ?></button></span><div class="rb"><?php
        if ($type === 'list') { echo '<input name="' . e($name) . '[]" maxlength="300" aria-label="' . e($label) . '" value="' . e($v) . '">'; }
        else { foreach ($o as $k => $sf) { echo App\Core\View::make('admin/field', ['n' => $k, 'name' => $name . "[$i][$k]", 'f' => $sf, 'value' => $v[$k] ?? '', 'error' => '']); } } ?></div><button type="button" class="x" data-rm aria-label="Remove"><?= icon('trash', 18) ?></button></li><?php }; ?>
<ul class="rep"><?php foreach (array_values((array) $value) as $i => $v) { $row((string) $i, $v); } ?></ul><template><?php $row('__i__', $type === 'list' ? '' : []) ?></template><button type="button" class="b" data-add><?= icon('plus', 16) ?> Add</button>
<?php break; case 'password': ?><input<?= $a ?> type="password" name="<?= e($name) ?>" autocomplete="new-password" placeholder="<?= !empty($set) ? 'A password is saved. Leave empty to keep it.' : '' ?>"><?php if (!empty($set)): ?><label class="mini"><input type="checkbox" name="<?= e($name) ?>_clear" value="1"> Remove the saved password</label><?php endif ?>
<?php break; default: ?><input<?= $a ?> name="<?= e($name) ?>" value="<?= e($value) ?>"<?= isset($o['max']) ? ' maxlength="' . $o['max'] . '"' : '' ?><?= isset($o['count']) ? ' data-count="' . $o['count'] . '"' : '' ?>><?php if ($type === 'url'): ?><small>/page-name for a page on this website, https://... for another website, <b>whatsapp</b> or <b>call</b></small><?php endif ?>
<?php endswitch ?>
<?php if ($hint || $error): ?><div id="<?= $id ?>-h"><?php if ($hint): ?><small><?= e($hint) ?></small><?php endif ?><?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?></div><?php endif ?></<?= $group ? 'fieldset' : 'div' ?>>
