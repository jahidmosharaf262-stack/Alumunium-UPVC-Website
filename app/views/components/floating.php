<div class="tabs" role="group" aria-label="Quick contact">
  <a href="<?= e(tel_link()) ?>"><?= icon('phone', 18) ?> Call Now</a>
  <a href="<?= e(App\Models\Pages::url('quote')) ?>"><?= icon('chat', 18) ?> Enquiry</a>
</div>
<a class="wa-pill" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 24) ?> WhatsApp</a>
<button class="to-top" type="button" hidden><?= icon('up', 24) ?><span class="sr">Back to top</span></button>
<div class="float" role="group" aria-label="Call or WhatsApp">
  <a class="float-call" href="<?= e(tel_link()) ?>"><?= icon('phone', 24) ?> Call</a>
  <a class="float-wa" href="<?= e(wa_link($service)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 26) ?> WhatsApp</a>
</div>
