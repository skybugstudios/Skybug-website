<?php
$names = array_map(static fn (array $s): string => $s['title'], $schema) + ['restore' => 'an earlier version'];
$most = max(1, ...array_column($rows, 'count'));
$cards = [
    ['films', 'Films', 'film', $stats['films'], 'across ' . count($rows) . ' reels', '/admin/edit/work'],
    ['videos', 'Films with a video', 'video', $stats['videos'], 'of ' . $stats['films'] . ' films', '/admin/edit/work'],
    ['clients', 'Clients', 'badge', $stats['clients'], 'on the logo wall', '/admin/edit/clients'],
    ['seo', 'SEO check', 'gauge', $stats['seo'] . '%', $issues ? $issues . ($issues === 1 ? ' thing' : ' things') . ' to fix' : 'nothing to fix', '/admin/seo'],
];
?>
<section class="welcome"><div><h2>Welcome back, <?= $e(explode(' ', $user['name'])[0]) ?></h2><p>Everything on the <?= $e($siteName) ?> website is edited from here.</p></div><a class="btn main" href="/admin/edit/work"><?= $part('admin/icon', ['name' => 'plus']) ?><span>Add a film</span></a></section>
<section class="stats" aria-label="Numbers">
  <?php foreach ($cards as [$key, $label, $icon, $value, $note, $to]): ?><a class="card stat" href="<?= $e($to) ?>"><span class="stat-top"><?= $e($label) ?><i class="tile"><?= $part('admin/icon', ['name' => $icon]) ?></i></span><b data-stat="<?= $key ?>"><?= $e($value) ?></b><small><?= $e($note) ?></small></a>
  <?php endforeach ?>
</section>
<div class="split">
  <section class="card"><h2>Films in each reel</h2><p class="sub">Reels with fewer than three films show “coming soon” frames.</p>
    <ul class="bars"><?php foreach ($rows as $r): ?><li><span><?= $e($r['name']) ?></span><i><b style="width:<?= round($r['count'] / $most * 100) ?>%"></b></i><em><?= $r['count'] ?></em></li><?php endforeach ?></ul>
  </section>
  <div class="stack">
    <section class="card"><h2>Next steps</h2><p class="sub">What the website still needs.</p>
      <?php if ($todo): ?><ul class="todo"><?php foreach ($todo as $t): ?><li><a href="<?= $e($t['to']) ?>"><b><?= $e($t['title']) ?></b><small><?= $e($t['text']) ?></small></a></li><?php endforeach ?></ul><?php else: ?><p class="empty">All done. The website has everything it needs.</p><?php endif ?>
    </section>
    <section class="card"><h2>Recent changes</h2>
      <?php if ($recent): ?><ul class="log"><?php foreach ($recent as $b): ?><li><span class="av" aria-hidden="true"><?= $e(mb_substr($b['user'], 0, 1)) ?></span><div><b><?= $e($b['user']) ?></b> <?= $b['section'] === 'restore' ? 'restored' : 'edited' ?> <?= $e($names[$b['section']] ?? $b['section']) ?><small><time datetime="<?= $e($b['at']) ?>"><?= $e(gmdate('j M Y, H:i', (int) strtotime($b['at']))) ?> UTC</time></small></div></li><?php endforeach ?></ul><a class="more" href="/admin/history">See all changes</a><?php else: ?><p class="empty">No changes yet. Each save shows up here.</p><?php endif ?>
    </section>
  </div>
</div>
