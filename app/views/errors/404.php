<?php
$b = '<section class="sec thanks"><div class="wrap"><h1>' . e(t('We could not find this page')) . '</h1><p class="lead">' . e($message ?: t('The address may have changed, or the link may be wrong.')) . '</p><p class="btns"><a class="btn btn-lg" href="/">' . e(t('Go to the home page')) . '</a> <a class="btn btn-lg btn-dark" href="' . e(App\Models\Pages::url('contact')) . '">' . e(t('Contact us')) . '</a></p></div></section>';
ob_start();
component('services', ['data' => ['heading' => t('Were you looking for one of these?')]]);
echo App\Controllers\PublicController::layout($b . ob_get_clean(), ['title' => t('Page Not Found') . ' | ' . setting('business_name'), 'description' => t('This page does not exist.'), 'path' => '/404', 'type' => 'not_found', 'noindex' => true]);
