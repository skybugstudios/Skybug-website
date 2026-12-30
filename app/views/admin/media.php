<?php
$sections = [];
foreach ($files as $f) {
    $sections += $f['used'];
}
$unused = count(array_filter($files, static fn (array $f): bool => !$f['used']));
?>
<section class="drop" id="drop"><div><h2>Upload photos and clips</h2><p>JPG, PNG, WebP, GIF, MP4 or WebM, up to <?= $e($limit) ?> each.<?= $space !== null ? ' ' . $e($space) . ' used.' : '' ?> Bigger photos are shrunk to fit. Longer videos belong on YouTube or Google Drive: paste their link where you add the film.</p></div><label class="btn main"><?= $part('admin/icon', ['name' => 'upload']) ?><span>Choose files</span><input type="file" id="files" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"></label></section>
<div class="tools"><div class="filters" role="group" aria-label="Show files used in"><button type="button" data-show="" aria-pressed="true">All</button><?php foreach ($sections as $key => $title): ?><button type="button" data-show="<?= $e($key) ?>" aria-pressed="false"><?= $e($title) ?></button><?php endforeach; if ($unused): ?><button type="button" data-show="-" aria-pressed="false">Not used</button><?php endif ?></div>
<div class="search"><label class="vh" for="find">Find a file by name</label><input type="search" id="find" placeholder="Find a file"></div></div>
<ul class="media" id="media">
<?php foreach ($files as $f): ?>
  <li class="card" data-url="<?= $e($f['url']) ?>" data-used="<?= $e(implode(' ', array_keys($f['used']))) ?>"><div class="thumb"><?php if ($f['kind'] === 'video'): ?><video src="<?= $e($f['url']) ?>" preload="metadata" muted></video><?php else: ?><img src="<?= $e($f['url']) ?>" alt="" loading="lazy"><?php endif ?></div>
    <div class="meta"><b title="<?= $e($f['name']) ?>"><?= $e($f['name']) ?></b><small><?= $e($f['size'] >= 1048576 ? round($f['size'] / 1048576, 1) . ' MB' : max(1, round($f['size'] / 1024)) . ' KB') ?></small><small><?= $f['used'] ? 'Used in ' . $e(implode(', ', $f['used'])) : 'Not used' ?></small></div>
    <?php if ($f['uploaded']): ?><button class="iconbtn danger" type="button" data-delete title="Delete file" aria-label="Delete <?= $e($f['name']) ?>"><?= $part('admin/icon', ['name' => 'trash']) ?></button><?php endif ?></li>
<?php endforeach ?>
</ul>
<p class="empty" id="none" hidden>No files match. Clear the search or choose another section.</p>
