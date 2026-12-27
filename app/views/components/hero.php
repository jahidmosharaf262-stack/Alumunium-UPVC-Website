<?php
use App\Core\Database as DB;
use App\Models\{Media, Menus};
$slides ??= App\Core\Lang::rows(DB::all("SELECT * FROM slides WHERE status='published' AND deleted_at IS NULL ORDER BY sort, id"));
$many = count($slides) > 1;
$row = static fn(array $s) => array_slice(array_values(array_filter(array_map('intval', json_list($s['photos'] ?? null)), static fn($i) => $i && Media::get($i))), 0, 3);
$banner = (bool) array_filter($slides, static fn($s) => $row($s) || (!empty($s['banner']) && $s['image_id'] && Media::get((int) $s['image_id'])));
?>
<section class="hero<?= $banner ? ' has-banner' : '' ?>" aria-label="<?= e(t('Welcome')) ?>">
  <div class="slider" <?= $many ? 'data-slider aria-roledescription="carousel"' : '' ?>>
  <?php foreach ($slides as $i => $s): $h = $i === 0 ? 'h1' : 'h2'; $trio = $row($s); $m = !$trio && $s['image_id'] ? Media::get((int) $s['image_id']) : null; $b = $m && !empty($s['banner']);
      $side = $m && !$b && $m['width'] < 1.45 * $m['height']; // a tall photo is shown whole beside the text ?>
    <div class="slide<?= $b ? ' banner-slide' : ($side ? ' side-slide' : ($trio ? ' trio-slide' : '')) ?><?= $i ? '' : ' on' ?>" <?= $many ? 'role="group" aria-roledescription="slide" aria-label="' . e(t('{a} of {b}', ['a' => $i + 1, 'b' => count($slides)])) . '"' : '' ?><?= $i ? ' inert' : '' ?>>
      <?php if ($trio): ?><div class="slide-bg trio"><?php foreach ($trio as $p) { echo picture($p, '', '', '(max-width: 960px) ' . intdiv(100, count($trio)) . 'vw, 22vw', $i === 0); } ?></div>
      <?php else: ?><div class="slide-bg<?= $m ? ' photo' : '' ?>"<?= $side ? ' aria-hidden="true"' : '' ?>><?= $m ? picture((int) $m['id'], '', '', $b ? '(max-width: 960px) 196vw, 135vw' : ($side ? '(max-width: 960px) 100vw, 560px' : '100vw'), $i === 0) : drawing($s['drawing']) ?></div><?php endif ?>
      <?php if ($side): ?><div class="slide-photo"><?= picture((int) $m['id'], '', '', '(max-width: 960px) 100vw, 560px') ?></div><?php endif ?>
      <div class="wrap"><div class="slide-text">
        <<?= $h ?>><?= e($s['heading']) ?></<?= $h ?>>
        <p><?= e($s['text']) ?></p>
        <p class="btns">
          <?php if ($s['button1_text'] !== ''): ?><a class="btn btn-lg" href="<?= e(Menus::href($s['button1_url'])) ?>"><?= e($s['button1_text']) ?></a><?php endif ?>
          <?php if ($s['button2_text'] !== ''): $wa = strtolower($s['button2_url']) === 'whatsapp'; ?><a class="btn btn-lg <?= $wa ? 'btn-wa' : 'btn-line' ?>" href="<?= e(Menus::href($s['button2_url'])) ?>"<?= $wa ? ' target="_blank" rel="noopener"' : '' ?>><?= $wa ? icon('whatsapp', 22) : '' ?> <?= e($s['button2_text']) ?></a><?php endif ?>
        </p>
      </div></div>
    </div>
  <?php endforeach ?>
  <?php if (!$slides): ?><div class="slide on"><div class="slide-bg"><?= drawing('hero-glass') ?></div><div class="wrap"><div class="slide-text"><h1><?= e(setting('business_name')) ?></h1></div></div></div><?php endif ?>
  </div>
</section>
