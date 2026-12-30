<?php
$groups = [];
foreach ($panel->menu() as $name => $keys) {
    foreach ($keys as $key) {
        $x = $panel->screens()[$key];
        $groups[$name][] = ['key' => $key, 'to' => "/admin/edit/$key", 'icon' => $x['icon'], 'title' => $x['title']];
    }
}
$groups['Media'][] = ['key' => 'media', 'to' => '/admin/media', 'icon' => 'image', 'title' => 'All files'];
array_push($groups['Settings'],
    ['key' => 'seo-check', 'to' => '/admin/seo', 'icon' => 'gauge', 'title' => 'SEO check'],
    ['key' => 'history', 'to' => '/admin/history', 'icon' => 'history', 'title' => 'History'],
    ['key' => 'account', 'to' => '/admin/account', 'icon' => 'user', 'title' => 'Account and people']);
$top = [['key' => 'overview', 'to' => '/admin', 'icon' => 'dashboard', 'title' => 'Dashboard']];
$here = $template === 'seo' ? 'seo-check' : $current;
$link = static fn (array $l): string => '<li><a href="' . $e($l['to']) . '"' . ($l['key'] === $here ? ' aria-current="page"' : '') . '>' . $part('admin/icon', ['name' => $l['icon']]) . '<span>' . $e($l['title']) . '</span></a></li>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?= $part('admin/head') ?>
</head>
<body data-csrf="<?= $e($csrf) ?>" data-upload-limit="<?= $e($uploadLimit) ?>">
<a class="skip" href="#main">Skip to content</a>
<div class="shell">
  <aside class="side" id="side" aria-label="Panel menu">
    <a class="brand" href="/admin"><img src="/assets/img/logo-light.png" alt="" width="66" height="28"><span>Studio panel</span></a>
    <nav aria-label="Panel">
      <ul><?= implode('', array_map($link, $top)) ?></ul>
      <?php foreach ($groups as $name => $links): ?><h2><?= $e($name) ?></h2><ul><?= implode('', array_map($link, $links)) ?></ul><?php endforeach ?>
    </nav>
    <div class="me"><span class="av" aria-hidden="true"><?= $e(mb_substr($user['name'], 0, 1)) ?></span><div><b><?= $e($user['name']) ?></b><small><?= $e($user['email']) ?></small></div>
      <form method="post" action="/admin/logout"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="iconbtn" title="Sign out" aria-label="Sign out"><?= $part('admin/icon', ['name' => 'logout']) ?></button></form></div>
  </aside>
  <div class="scrim" id="scrim"></div>
  <div class="page">
    <header class="bar">
      <button class="iconbtn only-small" id="menu" aria-label="Open menu" aria-expanded="false" aria-controls="side"><?= $part('admin/icon', ['name' => 'menu']) ?></button>
      <h1><?= $e($title) ?></h1>
      <div class="bar-end">
        <button class="iconbtn" id="theme" type="button" aria-label="Switch between light and dark"><span class="sun"><?= $part('admin/icon', ['name' => 'moon']) ?></span><span class="moon"><?= $part('admin/icon', ['name' => 'sun']) ?></span></button>
        <?php [$path, $spot] = explode('#', $section['view'] ?? '/', 2) + [1 => ''] ?><a class="btn" href="/admin/view?page=<?= $e(rawurlencode($path) . ($spot !== '' ? "#$spot" : '')) ?>" target="_blank" rel="noopener"><?= $part('admin/icon', ['name' => 'external']) ?><span>View website</span></a>
      </div>
    </header>
    <main id="main" tabindex="-1">
      <?php if ($notice !== ''): ?><p class="notice" role="status"><?= $part('admin/icon', ['name' => 'info']) ?><?= $e($notice) ?></p><?php endif ?>
      <?= $part('admin/' . $template) ?>
    </main>
  </div>
</div>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
</body>
</html>
