<?php $names = array_map(static fn (array $s): string => $s['title'], $schema) + ['restore' => 'an earlier version'] ?>
<section class="welcome"><div><h2>Welcome back, <?= $e(explode(' ', $user['name'])[0]) ?></h2><p><b data-stat="videos"><?= $stats['videos'] ?></b> of <b data-stat="films"><?= $stats['films'] ?></b> films have a video. <b data-stat="clients"><?= $stats['clients'] ?></b> clients on the logo wall.</p></div><a class="btn main" href="/admin/edit/films"><?= $part('admin/icon', ['name' => 'plus']) ?><span>Add a film</span></a></section>
<h2 class="mid">Photos and videos by section</h2>
<p class="sub">Choose a section to add, replace or reorder what’s in it.</p>
<ul class="places">
  <?php foreach ($places as $p): $isLogo = $p['needs'] === 'logo' ?>
  <li><a data-place="<?= $e($p['title']) ?>" data-count="<?= $p['count'] ?>" data-missing="<?= $p['missing'] ?>" href="<?= $e($p['to']) ?>"><span class="strip<?= array_filter($p['stills']) ? '' : ' none' ?><?= $isLogo ? ' logos' : '' ?><?= $p['needs'] === 'photo' ? ' tall' : '' ?>" aria-hidden="true"><?php foreach (array_filter($p['stills']) as $s): ?><?php if (preg_match('/\.(mp4|webm)$/i', $s)): ?><video src="<?= $e($s) ?>" preload="metadata" muted></video><?php else: ?><img src="<?= $e($s) ?>" alt="" loading="lazy"><?php endif; endforeach; if (!array_filter($p['stills'])): ?><i><?= $part('admin/icon', ['name' => $p['count'] ? 'video' : 'plus']) ?></i><?php endif ?></span>
    <b><?= $e($p['title']) ?></b><?php if ($p['count'] === 0): ?><small>Nothing here yet</small><?php elseif ($p['missing']): ?><small class="warn"><?= $p['missing'] ?> of <?= $p['count'] ?> without a <?= $p['needs'] ?></small><?php else: ?><small><?= $p['title'] === 'Showreel' ? 'Video added' : $p['count'] . ', all with a ' . $p['needs'] ?></small><?php endif ?></a></li>
  <?php endforeach ?>
</ul>
<div class="cards">
  <section class="card"><h2>Recent changes</h2>
    <?php if ($recent): ?><ul class="log"><?php foreach ($recent as $b): ?><li><span class="av" aria-hidden="true"><?= $e(mb_substr($b['user'], 0, 1)) ?></span><div><b><?= $e($b['user']) ?></b> <?= $b['section'] === 'restore' ? 'restored' : 'edited' ?> <?= $e($names[$b['section']] ?? $b['section']) ?><small><time datetime="<?= $e($b['at']) ?>"><?= $e(gmdate('j M Y, H:i', (int) strtotime($b['at']))) ?> UTC</time></small></div></li><?php endforeach ?></ul><a class="more" href="/admin/history">See all changes</a><?php else: ?><p class="empty">No changes yet. Each save shows up here.</p><?php endif ?>
  </section>
  <section class="card"><h2>SEO check</h2><p class="score"><b data-stat="seo"><?= $stats['seo'] ?>%</b> <?= $issues ? $issues . ($issues === 1 ? ' thing' : ' things') . ' to fix' : 'Nothing to fix' ?></p><a class="more" href="/admin/seo">Open the SEO check</a></section>
</div>
