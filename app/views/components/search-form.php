<?php /** @var string $id  @var string $q */ ?>
<form class="find-form" action="/search" method="get" role="search">
  <label class="sr" for="<?= e($id) ?>">Search the website</label>
  <input id="<?= e($id) ?>" type="search" name="q" value="<?= e($q ?? '') ?>" maxlength="80" placeholder="Search, for example shower glass" autocomplete="off">
  <button type="submit"><?= icon('search', 22) ?><span class="sr">Search</span></button>
</form>
