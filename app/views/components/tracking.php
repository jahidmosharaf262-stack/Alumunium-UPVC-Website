<?php
use App\Models\Tracking;
/** Tracking codes in the head of every public page. Nothing is loaded while a tool is off. */
if (isset($GLOBALS['preview'])) { return; }
$page = Tracking::event('page');
$layer = Tracking::layer($meta);
$js = static fn(array $a) => json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
// Google Analytics has a data layer of its own (gaLayer), so that Tag Manager never sees its events a second time.
?>
<?php if (Tracking::on('gtm')): ?><script nonce="<?= nonce() ?>">window.dataLayer=window.dataLayer||[];dataLayer.push(<?= $js($layer) ?>);(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f)})(window,document,'script','dataLayer','<?= e(setting('gtm_id')) ?>')</script>
<?php endif ?>
<?php if (Tracking::on('ga')): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(setting('ga_id')) ?>&amp;l=gaLayer" nonce="<?= nonce() ?>"></script>
<script nonce="<?= nonce() ?>">window.gaLayer=window.gaLayer||[];function gtag(){gaLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e(setting('ga_id')) ?>',<?= $js(['content_group' => $layer['page_type'], 'page_language' => $layer['page_language']] + ($page ? [] : ['send_page_view' => false])) ?>)</script>
<?php endif ?>
<?php if (Tracking::on('pixel')): ?><script nonce="<?= nonce() ?>">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e(setting('pixel_id')) ?>');<?= $page ? "fbq('track','PageView')" : '' ?></script>
<?php endif ?>
<?php if (Tracking::on('tiktok')): ?><script nonce="<?= nonce() ?>">!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=r;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};var s=d.createElement("script");s.type="text/javascript";s.async=!0;s.src=r+"?sdkid="+e+"&lib="+t;var f=d.getElementsByTagName("script")[0];f.parentNode.insertBefore(s,f)};ttq.load('<?= e(setting('tiktok_id')) ?>');<?= $page ? 'ttq.page()' : '' ?>}(window,document,'ttq')</script>
<?php endif ?>
<?php if (Tracking::on('clarity')): ?><script nonce="<?= nonce() ?>">(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})(window,document,'clarity','script','<?= e(setting('clarity_id')) ?>');<?php foreach ($layer as $k => $v): ?>clarity('set','<?= $k ?>',<?= $js([$v]) ?>);<?php endforeach ?></script>
<?php endif ?>
