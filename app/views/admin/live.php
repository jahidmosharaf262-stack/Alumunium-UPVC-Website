<?php
use App\Models\{Places, Visits};
/** The map of visitors on the Dashboard. admin.js asks for it again while the page is open. @var array $places  @var bool $example */
$areas = array_intersect_key($places, Visits::AREAS);
$away = array_diff_key($places, Visits::AREAS, ['QA' => 1, '' => 1]);
$rest = array_slice($away, 7, null, true);
$away = array_slice($away, 0, 7, true);
$cards = Visits::cards(array_keys($areas));
$sum = static fn(array $a, int $i) => array_sum(array_column($a, $i));
[$cx, $h] = [Visits::WIDE / 2, Visits::HIGH];
$now = static fn(int $n) => $n ? '<span class="lv-on"><b>' . $n . '</b> <span>now</span></span>' : '';
?>
<div class="lv-h"><h2 class="with"><span class="chip"><?= icon('globe', 18) ?></span> Visitors on your website</h2><dl><div class="on"><dt>Now</dt><dd><?= $sum($places, 1) ?></dd></div><div><dt>Today</dt><dd><?= $sum($places, 0) ?></dd></div></dl></div>
<?php if ($example): ?><p class="msg lv-ex"><b>This is an example.</b> <span>These numbers are made up and are not your visitors.</span> <a href="/admin#live">Show the real visitors</a></p>
<?php elseif (!$places): ?><p class="empty lv-ex"><span>No visitors yet today. They appear here as soon as somebody opens the website.</span> <a href="/admin?map=example#live">See an example</a></p><?php endif ?>
<div class="lv"><div class="lv-stage"><div class="lv-map"><svg viewBox="0 0 <?= Visits::WIDE ?> <?= $h ?>" aria-hidden="true"><path class="lv-dots" d="<?= Visits::dots() ?>"/>
<?php foreach ($cards as $k => [$side, $y]): [$x0, $y0] = Visits::point(Visits::AREAS[$k][1], Visits::AREAS[$k][2]); $x1 = $side === 'left' ? 212 : Visits::WIDE - 212; $m = ($x0 + $x1) / 2; ?><path class="lv-line c-<?= Visits::AREAS[$k][3] ?>" d="M<?= "$x0 {$y0}C$m $y0 $m $y $x1 $y" ?>"/><?php endforeach ?>
<?php foreach (array_diff_key(Visits::AREAS, $areas) as [, $lat, $lng]): [$x, $y] = Visits::point($lat, $lng); ?><circle class="lv-idle" cx="<?= $x ?>" cy="<?= $y ?>" r="5"/><?php endforeach ?>
<?php $i = count($areas); foreach (array_reverse($areas, true) as $k => [$n, $live]): [$x, $y] = Visits::point(Visits::AREAS[$k][1], Visits::AREAS[$k][2]); ?><g class="lv-pin c-<?= Visits::AREAS[$k][3] ?>"><?php if ($live): ?><circle class="lv-pulse" cx="<?= $x ?>" cy="<?= $y ?>" r="14"/><?php endif ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="14"/><text x="<?= $x ?>" y="<?= $y + 5.5 ?>"><?= $i-- ?></text></g><?php endforeach ?></svg></div>
<?php if ($areas): ?><ol class="lv-cards"><?php $i = 0; foreach ($areas as $k => [$n, $live]): [$side, $y] = $cards[$k]; ?><li class="c-<?= Visits::AREAS[$k][3] ?> at-<?= $side ?>" style="--y:<?= round($y / $h * 100, 2) ?>%"><i aria-hidden="true"><?= ++$i ?></i><div><span><?= Visits::AREAS[$k][0] ?></span><p><b><?= $n ?></b> <span>today</span></p><?= $now($live) ?></div></li><?php endforeach ?></ol><?php endif ?></div>
<div class="lv-away"><h3>From other countries</h3><?php if (!$away): ?><p class="empty">Nobody from another country today.</p><?php else: ?><ul><?php foreach ($away as $k => [$n, $live]): ?><li><i aria-hidden="true" translate="no"><?= e($k) ?></i><span data-country="<?= e($k) ?>" translate="no"><?= e($k) ?></span><?= $now($live) ?><b><?= $n ?></b></li><?php endforeach ?><?php if ($rest): ?><li><i aria-hidden="true">+</i><span>Other countries</span><?= $now($sum($rest, 1)) ?><b><?= $sum($rest, 0) ?></b></li><?php endif ?></ul><?php endif ?>
<?php $odd = array_filter(['Qatar, area not known' => $places['QA'] ?? null, 'Country not known' => $places[''] ?? null]); if ($odd): ?><h3>Not on the map</h3><ul><?php foreach ($odd as $label => [$n, $live]): ?><li><i aria-hidden="true">?</i><span><?= $label ?></span><?= $now($live) ?><b><?= $n ?></b></li><?php endforeach ?></ul><?php endif ?>
<p class="lv-note"><?= Places::ready() ? "The place comes from the internet connection. The country is usually right, the area is only a guess." : "The list of areas is not installed yet, so only the country is known, from the clock of the visitor's phone or computer." ?></p><p class="lv-note">Your own visits are not counted while you are logged in.</p><?php if (Places::ready()): ?><p class="lv-note"><a href="https://db-ip.com" target="_blank" rel="noopener" translate="no">IP Geolocation by DB-IP</a></p><?php endif ?></div></div>
