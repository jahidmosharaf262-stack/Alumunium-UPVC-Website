<?php
use App\Core\Csrf;
use App\Models\{Pages, Services};
/** Forms A (enquiry), B (short) and C (appointment). @var string $form */
$form ??= 'enquiry';
$selected ??= 0;
$heading ??= '';
$text ??= '';
$level ??= 'h2';
['errors' => $err, 'old' => $old] = form_state($form);
$id = static fn(string $n) => "$form-$n";
$val = static fn(string $n) => e($old[$n] ?? '');
$sel = (int) ($old['service'] ?? $selected);
$icons = ['name' => 'user', 'phone' => 'phone', 'location' => 'pin', 'service' => 'tools', 'date' => 'calendar', 'time' => 'clock', 'message' => 'chat'];
$field = static function (string $n, string $label, string $control, bool $req = false, string $class = '') use ($id, $err, $icons): void {
    $bad = $err[$n] ?? '';
    echo '<div class="field ' . $class . ($bad ? ' bad' : '') . '"><label for="' . $id($n) . '">' . e(t($label)) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : ' <span class="opt">' . e(t('(optional)')) . '</span>') . '</label>'
        . '<span class="ctl">' . icon($icons[$n], 20) . implode(' id="' . $id($n) . '" name="' . $n . '"' . ($req ? ' required' : '') . ' aria-describedby="' . $id($n) . '-e"' . ($bad ? ' aria-invalid="true"' : ''), explode('%', $control, 2)) . '</span>'
        . '<p class="err" id="' . $id($n) . '-e">' . e($bad) . '</p></div>';
};
$options = '<option value="">' . e(t('Please choose')) . '</option>';
foreach (Services::live() as $s) {
    $options .= '<option value="' . (int) $s['id'] . '"' . ((int) $s['id'] === $sel ? ' selected' : '') . '>' . e($s['title']) . '</option>';
}
?>
<form class="form form-<?= $form ?>" id="form-<?= $form ?>" action="<?= $form === 'appointment' ? '/appointment' : '/enquiry' ?>" method="post" novalidate>
  <?php if ($heading !== ''): ?><<?= $level ?> class="form-h"><?= e($heading) ?></<?= $level ?>><?php endif ?>
  <?php if ($text !== ''): ?><p class="form-t"><?= e($text) ?></p><?php endif ?>
  <p class="form-err" role="alert"><?= e($err['form'] ?? ($err ? t('Please check the boxes marked in red.') : '')) ?></p>
  <?= Csrf::field() ?>
  <input type="hidden" name="form" value="<?= $form ?>">
  <input type="hidden" name="from" value="<?= e(App\Core\Kernel::path()) ?>">
  <div class="hp" aria-hidden="true"><label for="<?= $id('website') ?>"><?= e(t('Leave this empty')) ?></label><input id="<?= $id('website') ?>" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="fields">
  <?php
    $field('name', 'Name', '<input%type="text" maxlength="120" autocomplete="name" value="' . $val('name') . '">', true);
    $field('phone', 'Contact number', '<input%type="tel" maxlength="40" autocomplete="tel" inputmode="tel" value="' . $val('phone') . '">', true);
    if ($form === 'enquiry') {
        $field('location', 'Working location', '<input%type="text" maxlength="190" autocomplete="address-level2" value="' . $val('location') . '">');
        $field('service', 'Work type', "<select%>$options</select>");
        $field('message', 'Message', '<textarea%rows="3" maxlength="3000">' . $val('message') . '</textarea>', false, 'full');
    } elseif ($form === 'appointment') {
        $field('location', 'Location', '<input%type="text" maxlength="190" autocomplete="address-level2" value="' . $val('location') . '">', true);
        $field('service', 'Service', "<select%>$options</select>", true);
        $field('date', 'Preferred date', '<input%type="date" min="' . date('Y-m-d') . '" max="' . date('Y-m-d', strtotime('+1 year')) . '" value="' . $val('date') . '">', true);
        $field('time', 'Preferred time', '<input%type="time" value="' . $val('time') . '">');
        $field('message', 'Message', '<textarea%rows="4" maxlength="3000">' . $val('message') . '</textarea>', false, 'full');
    }
  ?>
  </div>
  <button class="btn btn-send" type="submit"><?= e(t($form === 'appointment' ? 'Request appointment' : ($form === 'short' ? 'Send' : 'Send my request'))) ?> <?= icon('arrow', 20) ?></button>
  <p class="form-note"><?= e(t('We use your details only to answer you.')) ?> <a href="/privacy-policy"><?= e(t('Privacy policy')) ?></a></p>
</form>
