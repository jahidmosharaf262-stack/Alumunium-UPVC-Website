<?php
use App\Core\{Auth, Colour, Lang};
use App\Models\{Media, Pages};
/** @var string $body  @var array $meta */
$url = abs_url(Lang::path($meta['path']));
$fav = ($f = (int) setting('favicon_id')) ? Media::get($f) : null;
$ga = setting('ga_id');
$gtm = setting('gtm_id');
$pixel = setting('pixel_id');
?>
<!DOCTYPE html>
<html <?= Lang::html() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($meta['title']) ?></title>
<meta name="description" content="<?= e($meta['description']) ?>">
<?php if ($meta['noindex']): ?><meta name="robots" content="noindex">
<?php endif ?>
<link rel="canonical" href="<?= e($url) ?>">
<?php if (!$meta['noindex']): $en = abs_url($meta['path']); ?><link rel="alternate" hreflang="en" href="<?= e($en) ?>">
<link rel="alternate" hreflang="ar" href="<?= e(abs_url(rtrim('/ar' . $meta['path'], '/'))) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e($en) ?>">
<?php endif ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(setting('business_name')) ?>">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<meta property="og:description" content="<?= e($meta['description']) ?>">
<meta property="og:url" content="<?= e($url) ?>">
<meta property="og:image" content="<?= e(share_image((int) $meta['image_id'])) ?>">
<meta property="og:locale" content="<?= Lang::ar() ? 'ar_QA' : 'en_GB' ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="<?= e(setting('color_primary')) ?>">
<?php if ($g = setting('gsc_code')): ?><meta name="google-site-verification" content="<?= e($g) ?>">
<?php endif ?>
<?php if ($fav): ?><link rel="icon" href="<?= e(Media::thumb($fav)) ?>">
<?php else: ?><link rel="icon" href="/assets/img/favicon.png" type="image/png">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<?php endif ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= e(App\Core\Fonts::url()) ?>" media="print" id="fonts">
<style><?= Colour::css() . App\Core\Fonts::css() ?></style>
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<script nonce="<?= nonce() ?>">document.documentElement.classList.add('js');(function(l){l.sheet?l.media='all':l.addEventListener('load',function(){l.media='all'})})(document.getElementById('fonts'))</script>
<noscript><link rel="stylesheet" href="<?= e(App\Core\Fonts::url()) ?>"></noscript>
<?php foreach ($meta['schema'] as $s): ?>
<script type="application/ld+json"><?= json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach ?>
<?php if ($gtm): ?><script nonce="<?= nonce() ?>">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f)})(window,document,'script','dataLayer','<?= e($gtm) ?>')</script>
<?php endif ?>
<?php if ($ga): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>" nonce="<?= nonce() ?>"></script>
<script nonce="<?= nonce() ?>">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e($ga) ?>')</script>
<?php endif ?>
<?php if ($pixel): ?><script nonce="<?= nonce() ?>">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e($pixel) ?>');fbq('track','PageView')</script>
<?php endif ?>
</head>
<body>
<a class="skip" href="#main"><?= e(t('Skip to content')) ?></a>
<?php if (isset($GLOBALS['preview'])): ?><p class="preview-bar">Preview. These changes are not saved yet. Close this tab to go back.</p><?php endif ?>
<?php component('header', ['path' => $meta['path'], 'service' => $meta['service']]) ?>
<main id="main" tabindex="-1">
<?= $body ?>
</main>
<?php component('footer') ?>
<?php component('floating', ['service' => $meta['service']]) ?>
<?php if (Lang::ar()): ?><script type="application/json" id="texts"><?= json_encode(Lang::js(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif ?>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
