<?php $names = array_map(static fn (array $s): string => $s['title'], $schema) ?>
<section class="card"><h2>Earlier versions</h2><p class="sub">The last 30 versions are kept. Restoring one changes the whole website, not only that page.</p>
<?php if (!$backups): ?><p class="empty">No earlier versions yet. One is kept each time you save.</p><?php else: ?>
<ul class="log wide"><?php foreach ($backups as $b): ?><li><span class="av" aria-hidden="true"><?= $e(mb_substr($b['user'], 0, 1)) ?></span><div>Before <b><?= $e($b['user']) ?></b> <?= $b['section'] === 'restore' ? 'restored an earlier version' : 'edited ' . $e($names[$b['section']] ?? $b['section']) ?><small><time datetime="<?= $e($b['at']) ?>"><?= $e(gmdate('j M Y, H:i', (int) strtotime($b['at']))) ?> UTC</time></small></div>
<form method="post" action="/admin/history/restore" data-confirm="Restore the whole website to this version?"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($b['id']) ?>"><button class="btn"><?= $part('admin/icon', ['name' => 'undo']) ?><span>Restore</span></button></form></li><?php endforeach ?></ul>
<?php endif ?></section>
