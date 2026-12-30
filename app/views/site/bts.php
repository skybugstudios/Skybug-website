<?php
use Skybug\Film;
use Skybug\Video;
?>
<div class="bts bts-grid">
  <?php foreach ($bts['items'] as $b): $class = ['wide' => 'w', 'tall' => 't', 'large' => 'w t'][$b['size']] ?? ''; $video = Video::parse($b['media']) ?>
  <figure class="<?= $class ?>"><?php if ($video?->kind === 'file'): ?><video src="<?= $e($b['media']) ?>" muted loop playsinline controls preload="metadata" aria-label="<?= $e($b['caption']) ?>"></video><?php elseif ($video): ?><a class="play"<?= Film::link(['title' => $b['caption'], 'video' => $b['media'], 'shape' => $b['size'] === 'tall' ? 'tall' : 'wide']) ?> aria-label="Play <?= $e($b['caption']) ?>"><img src="<?= $e($video->still()) ?>" alt="" loading="lazy" decoding="async"><i>▶</i></a><?php else: ?><img src="<?= $e($b['media']) ?>" alt="<?= $e($b['caption']) ?>" loading="lazy" decoding="async"><?php endif ?><figcaption><?= $e($b['caption']) ?></figcaption></figure>
  <?php endforeach ?>
</div>
