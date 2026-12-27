<?php /** @var string $id  @var string $q */ ?>
<form class="find-form" action="/search" method="get" role="search">
  <label class="sr" for="<?= e($id) ?>"><?= e(t('Search the website')) ?></label>
  <input id="<?= e($id) ?>" type="search" name="q" value="<?= e($q ?? '') ?>" maxlength="80" placeholder="<?= e(t('Search, for example shower glass')) ?>" autocomplete="off">
  <button type="submit"><?= icon('search', 22) ?><span class="sr"><?= e(t('Search')) ?></span></button>
</form>
