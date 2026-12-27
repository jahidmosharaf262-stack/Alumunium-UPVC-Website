<section class="sec why"><div class="wrap">
  <h2><?= e($data['heading'] ?? '') ?></h2>
  <ul class="tiles"><?php foreach ($data['items'] ?? [] as $i): ?><li><?= icon($i['icon'] ?? 'check', 64) ?><div><h3><?= e($i['title'] ?? '') ?></h3><?php if ($i['text'] ?? ''): ?><p><?= e($i['text']) ?></p><?php endif ?></div></li><?php endforeach ?></ul>
</div></section>
