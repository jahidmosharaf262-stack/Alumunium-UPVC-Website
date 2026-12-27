<?php
$b = '<section class="sec thanks"><div class="wrap"><h1>We could not find this page</h1><p class="lead">' . e($message ?: 'The address may have changed, or the link may be wrong.') . '</p><p class="btns"><a class="btn btn-lg" href="/">Go to the home page</a> <a class="btn btn-lg btn-dark" href="' . e(App\Models\Pages::url('contact')) . '">Contact us</a></p></div></section>';
ob_start();
component('services', ['data' => ['heading' => 'Were you looking for one of these?']]);
echo App\Controllers\PublicController::layout($b . ob_get_clean(), ['title' => 'Page Not Found | ' . setting('business_name'), 'description' => 'This page does not exist.', 'path' => '/404', 'noindex' => true]);
