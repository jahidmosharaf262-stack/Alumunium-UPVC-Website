<?php
use App\Core\View;
/** One line for each of the newest visits. @var array $rows */
$kinds = ['mobile' => 'Mobile', 'tablet' => 'Tablet', 'computer' => 'Computer'];
if (!$rows): ?><p class="empty">No visits yet.</p><?php return; endif ?>
<ol class="vl"><?php foreach ($rows as $r): $stay = (int) round((strtotime($r['last_at']) - strtotime($r['first_at'])) / 60); $live = strtotime($r['last_at']) >= time() - App\Models\Visits::LIVE; ?>
<li><div class="vl-w"><b><?= View::make('admin/visit-place', ['place' => $r['place']]) ?></b><small><?= nice_date($r['first_at'], true) ?></small><?php if ($live): ?><span class="lv-on"><span>now</span></span><?php endif ?></div>
<div><span><?= $kinds[$r['device']] ?? 'Not known' ?></span><small translate="no"><?= e($r['browser']) ?></small></div>
<div><?= $r['source'] === '' ? '<span>Came directly</span>' : '<span class="vl-l">Came from</span> <span translate="no">' . e($r['source']) . '</span>' ?><small><span>First page:</span> <bdi translate="no" dir="ltr"><?= e($r['page']) ?></bdi></small></div>
<div class="vl-n"><span><b><?= (int) $r['pages'] ?></b> <span><?= (int) $r['pages'] === 1 ? 'page' : 'pages' ?></span></span><small><?php if ($stay): ?><b><?= $stay ?></b> <span>min</span><?php else: ?><span>under 1 min</span><?php endif ?></small></div></li><?php endforeach ?></ol>
