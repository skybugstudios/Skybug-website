<?= $part('site/phead', ['s' => $about]) ?>
<section class="band" style="padding-top:20px"><div class="wrap">
  <?= $part('site/heading', ['label' => $about['team_label'], 'title' => $about['team_title'], 'text' => $about['team_text']]) ?>
  <div class="team" id="team">
    <?php foreach ($team['members'] as $i => $m): $name = $e($m['name']); $initials = implode('', array_map(static fn (string $w): string => mb_substr($w, 0, 1), array_slice(explode(' ', $m['name']), 0, 2))) ?>
    <article class="mem" tabindex="0"><div class="card"><span class="mq" aria-hidden="true"><?= str_repeat("$name · ", 3) . "$name ·&nbsp;" ?></span><?php if ($m['photo'] !== ''): ?><img src="<?= $e($asset($m['photo'])) ?>" alt="<?= $name ?>, <?= $e($m['role']) ?>" loading="lazy" width="600" height="750"><?php else: ?><span class="ini" aria-hidden="true"><?= $e($initials) ?></span><?php endif ?><div class="vf" aria-hidden="true"><i></i><i></i><i></i><i></i></div><div class="rec" aria-hidden="true"><b>REC</b><span>SKY · <?= $two($i + 1) ?></span></div><div class="who"><h3><?= $name ?></h3><span class="role"><?= $e($m['role']) ?></span></div></div><p><?= $e($m['line']) ?></p></article>
    <?php endforeach ?>
  </div>
</div></section>
<hr class="glowline">
<section class="band"><div class="wrap">
  <div class="two"><div><p class="lab"><?= $e($about['studio_label']) ?></p><h2><?= $e($about['studio_title']) ?></h2></div><div><p class="lede"><?= $e($about['studio_text']) ?></p><p style="margin-top:26px"><a class="btn y" href="/contact"><?= $e($about['studio_button']) ?> <i>→</i></a></p></div></div>
  <p class="lab" style="margin-top:80px"><?= $e($about['beliefs_label']) ?></p><h2><?= $e($about['beliefs_title']) ?></h2>
  <div class="beliefs">
    <?php foreach ($about['beliefs'] as $b): ?><div class="belief"><h3><?= $e($b['title']) ?></h3><p><?= $e($b['text']) ?></p></div>
    <?php endforeach ?>
  </div>
</div></section>
<section class="band" style="background:var(--b2)"><div class="wrap">
  <p class="lab"><?= $e($about['clients_label']) ?></p><h2><?= $e($about['clients_title']) ?></h2>
  <?= $part('site/logos') ?>
</div></section>
<?= $part('site/quote', ['quote' => $about['quote'], 'button' => $about['quote_button'], 'to' => '/skybug-ai']) ?>
