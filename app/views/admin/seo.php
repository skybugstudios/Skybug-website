<?php
$score = \Skybug\SeoAudit::score($checks);
$groups = [];
foreach ($checks as $c) {
    $groups[$c['page']][] = $c;
}
$bad = count(array_filter($checks, static fn (array $c): bool => !$c['ok']));
?>
<section class="welcome"><div><h2><?= $score ?>% <?= $bad ? "with $bad " . ($bad === 1 ? 'thing' : 'things') . ' to fix' : 'and nothing to fix' ?></h2><p>These are the basics search engines look for. They don’t predict your ranking.</p></div><a class="btn main" href="/admin/edit/seo"><?= $part('admin/icon', ['name' => 'search']) ?><span>Edit SEO settings</span></a></section>
<div class="cards">
<?php foreach ($groups as $key => $list): ?>
  <section class="card"><h2><?= $e($pages[$key] ?? 'Whole website') ?></h2>
    <ul class="checks"><?php foreach ($list as $c): ?><li data-check="<?= $e($c['id']) ?>" data-ok="<?= $c['ok'] ? 1 : 0 ?>"><?= $part('admin/icon', ['name' => $c['ok'] ? 'ok' : 'warn']) ?><div><span class="vh"><?= $c['ok'] ? 'Good:' : 'Needs work:' ?></span> <?= $e($c['label']) ?><?php if (!$c['ok']): ?><small><?= $e($c['fix']) ?></small><?php endif ?></div></li><?php endforeach ?></ul>
  </section>
<?php endforeach ?>
</div>
