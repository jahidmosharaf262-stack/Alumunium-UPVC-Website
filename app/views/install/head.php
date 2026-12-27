<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Install the website</title>
<style>:root{<?php foreach (require APP_ROOT . '/config/defaults.php' as $k => $v) { if (str_starts_with($k, 'color_')) { echo '--color-' . substr($k, 6) . ":$v;"; } } ?>--on-primary:white;--on-accent:black;--color-link:var(--color-primary)}</style>
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>"></head><body class="solo">
