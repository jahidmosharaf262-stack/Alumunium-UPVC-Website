<?php
use App\Models\{Home, Menus};
$h = Home::all()['highlights'] ?? null;
$more = $h && $h['visible'] ? $h['data']['items'] ?? [] : [];
?>
<section class="sec"><div class="wrap intro">
  <div class="offset"><?= picture((int) ($data['image_id'] ?? 0), '', 'office', '(max-width: 900px) 100vw, 520px', false, $data['heading'] ?? '') ?></div>
  <div><h2 class="bar big"><?= e($data['heading'] ?? '') ?></h2>
    <div class="acc">
      <details name="intro" open><summary><?= e(t('About {name}', ['name' => setting('business_name')])) ?><?= icon('down', 18) ?></summary><div class="prose"><?= $data['html'] ?? '' ?>
        <?php if (($data['button_text'] ?? '') !== ''): ?><p><a href="<?= e(Menus::href($data['button_url'] ?? '/')) ?>"><b><?= e($data['button_text']) ?></b></a></p><?php endif ?></div></details>
      <?php foreach ($more as $i): ?><details name="intro"><summary><?= e($i['title'] ?? '') ?><?= icon('down', 18) ?></summary><p><?= text_br($i['text'] ?? '') ?></p></details>
      <?php endforeach ?>
    </div>
  </div>
</div></section>
