<?php
use App\Models\Tracking;
/** Tracking codes in the head of every public page. Nothing is loaded while a tool is off. */
if (isset($GLOBALS['preview'])) { return; }
$page = Tracking::event('page');
?>
<?php if (Tracking::on('gtm')): ?><script nonce="<?= nonce() ?>">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f)})(window,document,'script','dataLayer','<?= e(setting('gtm_id')) ?>')</script>
<?php endif ?>
<?php if (Tracking::on('ga')): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(setting('ga_id')) ?>" nonce="<?= nonce() ?>"></script>
<script nonce="<?= nonce() ?>">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e(setting('ga_id')) ?>'<?= $page ? '' : ',{send_page_view:false}' ?>)</script>
<?php endif ?>
<?php if (Tracking::on('pixel')): ?><script nonce="<?= nonce() ?>">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e(setting('pixel_id')) ?>');<?= $page ? "fbq('track','PageView')" : '' ?></script>
<?php endif ?>
<?php if (Tracking::on('clarity')): ?><script nonce="<?= nonce() ?>">(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})(window,document,'clarity','script','<?= e(setting('clarity_id')) ?>')</script>
<?php endif ?>
