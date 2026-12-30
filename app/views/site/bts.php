<div class="bts bts-grid">
  <?php foreach ($bts['items'] as $b): $class = ['wide' => 'w', 'tall' => 't', 'large' => 'w t'][$b['size']] ?? '' ?>
  <figure class="<?= $class ?>"><?php if (preg_match('/\.(mp4|webm)$/i', $b['media'])): ?><video src="<?= $e($b['media']) ?>" muted loop playsinline controls preload="metadata" aria-label="<?= $e($b['caption']) ?>"></video><?php else: ?><img src="<?= $e($b['media']) ?>" alt="<?= $e($b['caption']) ?>" loading="lazy" decoding="async"><?php endif ?><figcaption><?= $e($b['caption']) ?></figcaption></figure>
  <?php endforeach ?>
</div>
