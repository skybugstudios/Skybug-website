<div class="logos logo-grid">
  <?php foreach ($clients['items'] as $c): ?><div><?php if ($c['logo'] !== ''): ?><img src="<?= $e($asset($c['logo'])) ?>" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async"><?php else: ?><span class="wm"><?= $e($c['name']) ?></span><?php endif ?></div>
  <?php endforeach ?>
</div>
