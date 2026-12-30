<?php
/** A row of film cards. $films, $label */
use Skybug\Film;
?>
<div class="wgrid three">
  <?php foreach ($films as $f): $href = Film::href($f, $site['instagram']); $still = Film::still($f); $tag = $href !== '' ? 'a' : 'div' ?>
  <<?= $tag ?> class="wcard"<?php if ($href !== ''): ?> href="<?= $e($href) ?>" target="_blank" rel="noopener"<?php endif ?>><span class="th"><i style="--g:linear-gradient(135deg,<?= $e($f['gradient']) ?>)"></i><?php if ($still !== ''): ?><img src="<?= $e($asset($still)) ?>" alt="" loading="lazy" decoding="async"><?php endif; if ($href !== ''): ?><span class="pl"><b>▶</b></span><?php endif ?></span><small><?= $e($f['format']) ?></small><h3><?= $e($f['title']) ?></h3><p><?= $e($f['line']) ?></p></<?= $tag ?>>
  <?php endforeach;
  for ($i = count($films); $work['show_coming_soon'] && $i < 3; $i++): ?>
  <div class="wcard soon"><span class="th"><i></i><span class="pl"><b>Film coming soon</b></span></span><small><?= $e($label) ?></small><h3>New work on the way</h3><p>Fresh films are being added to this reel.</p></div>
  <?php endfor ?>
</div>
