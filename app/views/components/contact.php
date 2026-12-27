<section class="sec soft"><div class="wrap talk">
  <div class="talk-a"><h2 class="bar"><?= e($data['heading'] ?? '') ?></h2><p><?= e($data['text'] ?? '') ?></p><?php component('contact-list') ?></div>
  <?php component('form', ['form' => 'enquiry', 'heading' => $data['form_heading'] ?? '', 'text' => $data['form_text'] ?? '', 'level' => 'h3']) ?>
</div></section>
