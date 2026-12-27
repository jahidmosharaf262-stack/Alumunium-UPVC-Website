<?php
echo App\Core\View::make('install/head');
$f = static function (string $n, string $label, string $hint = '', string $type = 'text', string $auto = 'off') use ($old, $errors): void { ?>
<div class="fld<?= isset($errors[$n]) ? ' bad' : '' ?>"><label for="<?= $n ?>"><?= $label ?></label><input id="<?= $n ?>" name="<?= $n ?>" type="<?= $type ?>" autocomplete="<?= $auto ?>" value="<?= $type === 'password' ? '' : e($old[$n] ?? '') ?>"<?= $n === 'db_pass' ? '' : ' required' ?>><?php if ($hint): ?><small><?= $hint ?></small><?php endif ?><?php if (isset($errors[$n])): ?><p class="err"><?= e($errors[$n]) ?></p><?php endif ?></div>
<?php }; ?>
<main class="box wide"><h1>Install your website</h1><p>This takes about one minute. You do this only once.</p>
<?php if ($errors): ?><p class="msg msg-error" role="alert"><?= e($errors['form'] ?? 'Please check the boxes marked in red. Passwords must be typed again.') ?></p><?php endif ?>
<h2>1. Check of your hosting</h2><ul class="checks"><?php foreach ($checks as $label => $ok): ?><li class="<?= $ok ? 'ok' : 'no' ?>"><b><?= $ok ? 'OK' : 'Fix this' ?></b> <?= e($label) ?></li><?php endforeach ?></ul>
<form method="post" action="/install"><?= App\Core\Csrf::field() ?>
<h2>2. Your database</h2><p>Copy these from hPanel, under Databases. The database must be new and empty.</p>
<?php $f('db_name', 'Database name'); $f('db_user', 'Database user'); $f('db_pass', 'Database password', '', 'password', 'off'); $f('db_host', 'Database host', 'On Hostinger this is always localhost.'); ?>
<h2>3. Your admin login</h2><p>You will use this to log in at /admin. Please write it down somewhere safe.</p>
<?php $f('name', 'Your name', '', 'text', 'name'); $f('email', 'Your email', 'Used for "Forgot password".', 'email', 'email'); $f('username', 'Username', '', 'text', 'username'); $f('password', 'Password', 'At least 12 characters.', 'password', 'new-password'); $f('password2', 'Password again', '', 'password', 'new-password'); ?>
<button class="b b-main b-big">Install the website</button></form></main></body></html>
