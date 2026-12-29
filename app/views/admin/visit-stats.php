<?php
use App\Core\View;
/** The numbers under the map. admin.js asks for them again together with the map. @var array $s  @var bool $example */
$max = max(1, ...array_values($s['days']));
$name = static fn(string $list, string $k): string => match (true) {
    $list === 'place' => View::make('admin/visit-place', ['place' => $k]),
    $list === 'device' => '<span>' . (['mobile' => 'Mobile', 'tablet' => 'Tablet', 'computer' => 'Computer'][$k] ?? 'Not known') . '</span>',
    $k === '' => '<span>Direct</span>',
    default => '<span translate="no">' . e($k) . '</span>',
};
?>
<?php if ($example): ?><p class="msg lv-ex"><b>This is an example.</b> <span>These numbers are made up and are not your visitors.</span></p><?php endif ?>
<dl class="vs-sum"><?php foreach (['Visitors in total' => $s['total'], 'Page views' => $s['pages'], 'Visitors today' => $s['today']] as $label => $n): ?><div><dt><?= $label ?></dt><dd><?= number_format($n) ?></dd></div><?php endforeach ?></dl>
<p class="empty"><?php if ($s['robots']): ?><span>Visits of robots that are not counted:</span> <b><?= number_format($s['robots']) ?></b>. <?php endif ?><span>Somebody who comes back on another day counts again.</span></p>
<h3>Visitors in the last 7 days</h3><ol class="bars vs-days"><?php foreach ($s['days'] as $d => $n): ?><li><b><?= $n ?: '' ?></b><i style="--n:<?= max(.03, round($n / $max, 3)) ?>"<?= $n ? '' : ' class="none"' ?>></i><small><?= date('j', strtotime($d)) ?><span class="sr"> <?= date('F', strtotime($d)) ?>: <?= $n ?></span></small></li><?php endforeach ?></ol>
<div class="vs-lists"><?php foreach (['device' => 'Device', 'source' => 'Where they came from', 'place' => 'City or country'] as $list => $head): [$rows, $rest] = $s['lists'][$list]; ?><div><h3><?= $head ?></h3><?php if (!$rows): ?><p class="empty">Nothing yet.</p><?php else: ?><ul><?php foreach ($rows as $k => $n): ?><li style="--part:<?= round($n / max(1, $s['total']) * 100, 1) ?>%"><?= $name($list, (string) $k) ?><b><?= number_format($n) ?></b></li><?php endforeach ?><?php if ($rest): ?><li style="--part:<?= round($rest / max(1, $s['total']) * 100, 1) ?>%"><span>All others</span><b><?= number_format($rest) ?></b></li><?php endif ?></ul><?php endif ?></div><?php endforeach ?></div>
