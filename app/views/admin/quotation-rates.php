<?php
use App\Core\{Csrf, View};
use App\Models\Quote;
$units = array_map(static fn($u) => $u[0], Quote::UNITS);
$f = static function (string $n, array $def) use ($v, $errors): void { echo View::make('admin/field', ['n' => $n, 'f' => $def, 'value' => $v[$n], 'error' => $errors[$n] ?? '']); };
$row = static function (string $i, array $r) use ($units): void { ?><li class="ql rate<?= !empty($r['bad']) ? ' bad' : '' ?>"><span class="mv"><button type="button" data-up aria-label="Move up"><?= icon('up', 16) ?></button><button type="button" data-down aria-label="Move down"><?= icon('down', 16) ?></button></span>
<div class="fld"><label>Name in English <input name="rates[<?= $i ?>][name]" maxlength="190" dir="ltr" value="<?= e($r['name']) ?>"></label></div><div class="fld"><label>Name in Arabic <input name="rates[<?= $i ?>][name_ar]" maxlength="190" dir="rtl" lang="ar" value="<?= e($r['name_ar']) ?>"></label></div>
<div class="fld"><label>Price per <select name="rates[<?= $i ?>][unit]"><?php foreach ($units as $k => $l): ?><option value="<?= $k ?>"<?= $k === $r['unit'] ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label></div><div class="fld"><label>Rate <input name="rates[<?= $i ?>][rate]" inputmode="decimal" maxlength="20" dir="ltr" value="<?= e($r['rate']) ?>"></label></div><button type="button" class="x" data-rm aria-label="Remove"><?= icon('trash', 18) ?></button></li><?php }; ?>
<p class="back"><a href="/admin/quotations">Quotations</a></p><h1>Rates and units</h1>
<p class="help">Your own list of prices. Choose a name from this list in a quotation, and the unit and the rate are filled in. You can still change them there. Quotations that are already made do not change.</p>
<?php if ($errors): ?><p class="msg msg-error" role="alert">Nothing was saved yet. Please check the boxes marked in red.</p><?php endif ?>
<form method="post" action="/admin/quotations/rates" data-dirty><?= Csrf::field() ?>
<section class="panel c-green"><h2 class="with"><span class="chip"><?= icon('ruler', 18) ?></span> Rates</h2><?php if (isset($errors['rates'])): ?><p class="err"><?= $errors['rates'] ?></p><?php endif ?><?php if (!$rates): ?><p class="help">No rates yet. Press "Add a rate".</p><?php endif ?>
<fieldset class="fld qls"><legend class="sr">Rates</legend><ul class="rep"><?php foreach (array_values($rates) as $i => $r) { $row((string) $i, $r); } ?></ul><template><?php $row('__i__', ['name' => '', 'name_ar' => '', 'unit' => $v['quote_unit'], 'rate' => '']) ?></template><button type="button" class="b b-tone" data-add><?= icon('plus', 16) ?> Add a rate</button></fieldset></section>
<section class="panel ed c-blue"><h2 class="with"><span class="chip"><?= icon('gear', 18) ?></span> For every new quotation</h2><?php
$f('quote_unit', ['select', 'Usual way to count the price', ['options' => $units]]);
$f('quote_size', ['select', 'Usual unit of the sizes', ['options' => Quote::SIZE_NAMES]]);
$f('quote_currency', ['text', 'Currency', ['max' => 12]]);
$f('quote_days', ['text', 'Valid for how many days', ['max' => 3, 'hint' => 'Leave empty when a quotation has no last day.']]);
$f('quote_tax_label', ['text', 'Name of the tax', ['max' => 40, 'hint' => 'Leave empty when you do not add a tax.']]);
$f('quote_tax', ['text', 'Tax in percent', ['max' => 8]]);
$f('quote_terms', ['textarea', 'Usual terms', ['max' => 6000]]);
$f('quote_prefix', ['text', 'Start of the quotation number', ['max' => 20, 'hint' => 'The year and a number are added by themselves, for example Q-2026-0001.']]); ?></section>
<div class="save"><button class="b b-main b-big">Save</button></div></form>
