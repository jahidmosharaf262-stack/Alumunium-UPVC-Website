<?php
use App\Controllers\Admin\TrackingController as T;
use App\Core\{Csrf, View};
use App\Models\Tracking;
$sw = static function (string $n, string $label, bool $on): void { ?><label class="sw"><input type="checkbox" role="switch" name="<?= $n ?>" value="1"<?= $on ? ' checked' : '' ?>><i aria-hidden="true"></i><span class="sr"><?= e($label) ?></span></label><?php };
$count = count(array_filter(array_keys(Tracking::TOOLS), [Tracking::class, 'on']));
?>
<h1>Tags &amp; tracking</h1>
<p class="help">Connect your advertising and statistics tools here. Paste an ID, switch the tool on and press Save. A tool without an ID does nothing. <b><?= $count ? "$count of " . count(Tracking::TOOLS) . ' tools are running.' : 'No tool is running yet.' ?></b></p>
<?php if ($errors): ?><p class="msg msg-error" role="alert">Nothing was saved yet. Please check the boxes marked in red.</p><?php endif ?>
<?php if (Tracking::on('gtm') && array_filter(['pixel', 'tiktok', 'ga', 'clarity'], [Tracking::class, 'on'])): ?><p class="msg">Tag Manager is running together with other tools on this page. Do not add those same tools inside your Tag Manager too, or everything is counted twice.</p><?php endif ?>
<form method="post" action="/admin/tracking/save" data-dirty><?= Csrf::field() ?>
<div class="tools">
<?php foreach (T::CARDS as $k => [$name, $what, $ic, $tone, $where, $fields]): $on = Tracking::on($k); $ready = Tracking::ready($k); ?>
<section class="panel tool c-<?= $tone ?>">
  <div class="tool-h"><span class="chip"><?= icon($ic, 22) ?></span><div><h2><?= $name ?></h2><span class="tag <?= $on ? 't-published' : ($ready ? 't-draft' : 't-pending') ?>"><?= $on ? 'Running' : ($ready ? 'Switched off' : ($k === 'capi' && $saved ? 'Needs the Pixel ID' : 'Needs ' . ($k === 'capi' ? 'a token' : 'an ID'))) ?></span></div><?php $sw("track_$k", "Use $name", $v["track_$k"] === '1') ?></div>
  <p><?= $what ?></p>
  <?php foreach ($fields as $n => $f) { echo View::make('admin/field', ['n' => $n, 'f' => $f, 'value' => $v[$n], 'error' => $errors[$n] ?? '', 'set' => $n === 'capi_token' && $saved]); } ?>
  <?php if ($k === 'capi' && $last[0] !== ''): ?><p class="last <?= $last[0] === 'ok' ? 'good' : 'warn' ?>"><?= e($last[2]) ?> <small><?= nice_date($last[1], true) ?></small></p><?php endif ?>
  <details><summary>Where do I find it?</summary><p><?= e($where) ?></p></details>
</section>
<?php endforeach ?>
<section class="panel tool c-green"><div class="tool-h"><span class="chip"><?= icon('search', 22) ?></span><div><h2>Google Search Console</h2><span class="tag <?= $v['gsc_code'] !== '' ? 't-published' : 't-pending' ?>"><?= $v['gsc_code'] !== '' ? 'Code is on the website' : 'Needs a code' ?></span></div></div>
  <p>Shows which words people type in Google before they find you.</p><?= View::make('admin/field', ['n' => 'gsc_code', 'f' => $gsc, 'value' => $v['gsc_code'], 'error' => $errors['gsc_code'] ?? '']) ?>
  <details><summary>Where do I find it?</summary><p>search.google.com/search-console &gt; Add property &gt; URL prefix &gt; HTML tag.</p></details></section>
</div>
<section class="panel"><h2>Events</h2><p class="help">An event is something a visitor does. Switch off what you do not want to count. The switches work for all tools that are running.</p>
<ul class="events"><?php foreach (Tracking::EVENTS as $k => [$label, $what, $name, $meta, $server, $tt]): ?><li><div><b><?= $label ?></b><small><?= $what ?></small></div><div class="names"><code><?= $name ?></code><code class="fb"><?= $meta ?></code><code class="tt"><?= $tt ?></code><?php if ($server): ?><span class="tag t-contacted">Also by CAPI</span><?php endif ?></div><?php $sw("event_$k", $label, $v["event_$k"] === '1') ?></li><?php endforeach ?></ul>
<p class="help"><small>The first name is used in Google and Clarity, the second in Meta, the third in TikTok. If you switch off "Page view", Clarity and Tag Manager still see the visits, because they count them by themselves.</small></p></section>
<div class="save"><button class="b b-main b-big">Save</button></div></form>
<section class="panel"><h2>Data layer for Tag Manager</h2><p class="help">Only needed if you use Google Tag Manager. In Tag Manager, make a Custom Event trigger with the first name of an event above, and a Data Layer Variable for each name below. Names and phone numbers of customers are never put here.</p>
<ul class="events layer"><?php foreach (Tracking::LAYER as $k => $what): ?><li><code><?= $k ?></code><div><small><?= $what ?></small></div></li><?php endforeach ?></ul></section>
<form method="post" action="/admin/tracking/test" class="panel"><?= Csrf::field() ?><h2>Test the Conversions API</h2><p>In Meta Events Manager open <b>Test events</b>, copy the code and paste it here. The test does not count as a real customer.</p><div class="row"><label class="sr" for="code">Test code</label><input id="code" name="code" maxlength="30" placeholder="TEST12345" autocomplete="off"><button class="b">Send a test event</button></div></form>
<p class="msg">When you start using a tool, please name it in your <a href="/admin/pages">Privacy Policy</a>, so visitors know about it.</p>
