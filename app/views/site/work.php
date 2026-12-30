<?php ob_start() ?>
<div class="jump" role="navigation" aria-label="Work sections"><?php foreach ($work['categories'] as $c): ?><a class="chip" href="#<?= $e($c['slug']) ?>"><?= $e($c['name']) ?></a><?php endforeach; if ($bts['items']): ?><a class="chip" href="#bts"><?= $e($work['bts_label']) ?></a><?php endif ?></div>
<?= $part('site/phead', ['extra' => ob_get_clean(), 's' => $work]) ?>
<?php foreach ($work['categories'] as $i => $c): ?>
<section class="band wsec" id="<?= $e($c['slug']) ?>"<?= $i === 0 ? ' style="padding-top:24px"' : '' ?>><div class="wrap">
  <?= $part('site/heading', ['label' => $two($i + 1) . ' · ' . $c['name'], 'title' => $c['name'], 'text' => $c['line']]) ?>
  <?php if ($c['deliverables']): ?><div class="deliv"><?php foreach ($c['deliverables'] as $d): ?><span><?= $e($d) ?></span><?php endforeach ?></div><?php endif ?>
  <?= $part('site/films', ['films' => $c['films'], 'label' => $c['name']]) ?>
  <?php if ($c['slug'] === 'ai-films'): ?><p style="margin-top:30px"><a class="btn" href="/skybug-ai">Visit Skybug.ai <i>→</i></a></p><?php endif ?>
</div></section>
<?php endforeach; if ($bts['items']): ?>
<section class="band" id="bts" style="background:var(--b2)"><div class="wrap">
  <?= $part('site/heading', ['label' => $two(count($work['categories']) + 1) . ' · ' . $work['bts_label'], 'title' => $work['bts_title'], 'text' => $work['bts_text']]) ?>
  <?= $part('site/bts') ?>
</div></section>
<?php endif ?>
<?= $part('site/quote', ['quote' => $work['quote'], 'button' => $work['button'], 'to' => '/contact']) ?>
