<header class="phead band"><div class="wrap hgrid">
  <div><p class="lab"><?= $e($s['label']) ?></p><h1><?= $e($s['title']) ?></h1><?php if ($s['text'] !== ''): ?><p class="lede"><?= $e($s['text']) ?></p><?php endif ?><?= $extra ?? '' ?></div>
  <div class="st3d" data-slot="<?= $e($page) ?>" aria-hidden="true"></div>
</div></header>
