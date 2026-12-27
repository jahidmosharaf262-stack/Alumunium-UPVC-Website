<section class="steps-sec"><div class="wrap">
  <h2><?= e($data['heading'] ?? '') ?></h2>
  <ol class="steps"><?php foreach ($data['items'] ?? [] as $n => $i): ?><li><?= icon($i['icon'] ?? ['phone', 'doc', 'users'][$n % 3], 40) ?><h3><?= e($i['title'] ?? '') ?></h3><p><?= e($i['text'] ?? '') ?></p></li><?php endforeach ?></ol>
</div></section>
