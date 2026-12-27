<?php
use App\Core\{Csrf, View};
$t = ['login' => 'Log in', 'forgot' => 'Forgot password', 'reset' => 'Choose a new password'][$section];
echo View::make('admin/head', ['title' => $t]) ?>
<body class="solo"><main class="box"><p class="brand"><?= e(setting('business_name')) ?></p><h1><?= $t ?></h1><?= View::make('admin/flash') ?><?php if ($error): ?><p class="msg msg-error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/<?= $section ?><?= isset($token) ? '/' . e($token) : '' ?>"><?= Csrf::field() ?>
<?php if ($section === 'login'): ?>
<div class="fld"><label for="login">Username or email</label><input id="login" name="login" autocomplete="username" autocapitalize="none" required value="<?= e($login) ?>"></div>
<div class="fld"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
<button class="b b-main b-big">Log in</button><p><a href="/admin/forgot">Forgot password?</a></p>
<?php elseif ($section === 'forgot'): ?>
<p>Enter the email of your account. We will send you a link to choose a new password.</p><div class="fld"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required></div>
<button class="b b-main b-big">Send the link</button><p><a href="/admin/login">Back to log in</a></p>
<?php else: ?>
<div class="fld"><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required><small>At least 12 characters.</small></div>
<div class="fld"><label for="password2">New password again</label><input id="password2" name="password2" type="password" autocomplete="new-password" required></div><button class="b b-main b-big">Save the new password</button>
<?php endif ?></form></main></body></html>
