<section class="drop" id="drop"><div><h2>Upload photos and clips</h2><p>JPG, PNG, WebP, GIF, MP4 or WebM, up to <?= $e($limit) ?> each. Bigger photos are shrunk to fit. Drop files here or choose them.</p></div><label class="btn main"><?= $part('admin/icon', ['name' => 'upload']) ?><span>Choose files</span><input type="file" id="files" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"></label></section>
<ul class="media" id="media">
<?php foreach ($files as $f): ?>
  <li class="card" data-url="<?= $e($f['url']) ?>"><div class="thumb"><?php if ($f['kind'] === 'video'): ?><video src="<?= $e($f['url']) ?>" preload="metadata" muted></video><?php else: ?><img src="<?= $e($f['url']) ?>" alt="" loading="lazy"><?php endif ?></div>
    <div class="meta"><b title="<?= $e($f['name']) ?>"><?= $e($f['name']) ?></b><small><?= $e($f['size'] >= 1048576 ? round($f['size'] / 1048576, 1) . ' MB' : max(1, round($f['size'] / 1024)) . ' KB') ?> · <?= $f['used'] ? 'Used in ' . $e(implode(', ', $f['used'])) : 'Not used' ?></small></div>
    <?php if ($f['uploaded']): ?><button class="iconbtn danger" type="button" data-delete title="Delete file" aria-label="Delete <?= $e($f['name']) ?>"><?= $part('admin/icon', ['name' => 'trash']) ?></button><?php endif ?></li>
<?php endforeach ?>
</ul>
