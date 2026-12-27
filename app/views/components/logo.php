<?php
use App\Models\Media;
$name = setting('business_name');
$m = ($id = (int) setting('logo_id')) ? Media::get($id) : null;
$w = preg_split('/\s+/', $name) ?: [];
$n = count($w) === 3 ? 1 : 2;
$a = implode(' ', array_slice($w, 0, $n));
$b = implode(' ', array_slice($w, $n));
// A wide logo already shows the name large enough. A round or square one gets the name next to it.
$wide = $m && $m['width'] > 1.6 * $m['height'];
?>
<a class="logo" href="/" aria-label="<?= e(t('{name}, home page', ['name' => $name])) ?>">
<?php if ($m): ?><img src="<?= e(Media::thumb($m)) ?>" width="<?= (int) $m['width'] ?>" height="<?= (int) $m['height'] ?>" alt="">
<?php else: ?><svg width="42" height="42" viewBox="0 0 42 42" aria-hidden="true"><path class="lg-a" d="M3 3h36v36H3zM8 8v26h11V8zM23 8v26h11V8z" fill-rule="evenodd"/><path class="lg-b" d="M23 8h11v26z"/></svg>
<?php endif ?>
<?php if (!$wide): ?><span><b><?= e($a) ?></b><small><?= e($b) ?></small></span>
<?php endif ?>
</a>
