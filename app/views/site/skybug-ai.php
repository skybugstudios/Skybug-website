<?php $showcase = $ai['showcase'] || $work['show_coming_soon']; ob_start() ?>
<p style="margin-top:30px;display:flex;gap:12px;flex-wrap:wrap"><a class="btn y" href="/contact"><?= $e($ai['button']) ?> <i>→</i></a><?php if ($showcase): ?><a class="btn" href="#ai-showcase"><?= $e($ai['showcase_button']) ?> <i>→</i></a><?php endif ?></p>
<?= $part('site/phead', ['extra' => ob_get_clean(), 's' => $ai]) ?>
<section class="band" style="padding-top:20px"><div class="wrap">
  <?= $part('site/heading', ['label' => $ai['make_label'], 'title' => $ai['make_title'], 'text' => $ai['make_text']]) ?>
  <div class="ailist">
    <?php foreach ($ai['makes'] as $i => $m): ?><div><small><?= $two($i + 1) ?></small><h3><?= $e($m['title']) ?></h3><p><?= $e($m['text']) ?></p></div>
    <?php endforeach ?>
  </div>
</div></section>
<?php if ($showcase): ?>
<hr class="glowline">
<section class="band" id="ai-showcase"><div class="wrap">
  <?= $part('site/heading', ['label' => $ai['showcase_label'], 'title' => $ai['showcase_title'], 'text' => $ai['showcase_text']]) ?>
  <?= $part('site/films', ['films' => $ai['showcase'], 'label' => 'AI film']) ?>
</div></section>
<?php endif ?>
<section class="band" style="background:var(--b2)"><div class="wrap">
  <p class="lab"><?= $e($ai['why_label']) ?></p><h2><?= $e($ai['why_title']) ?></h2>
  <div class="why">
    <?php foreach ($ai['whys'] as $w): ?><div><b><?= $e($w['title']) ?></b><p><?= $e($w['text']) ?></p></div>
    <?php endforeach ?>
  </div>
  <?= $part('site/steps', ['steps' => $ai['steps']]) ?>
</div></section>
<?php if ($ai['faqs']): ?>
<section class="band"><div class="wrap two" style="align-items:start">
  <div><p class="lab"><?= $e($ai['faq_label']) ?></p><h2><?= $e($ai['faq_title']) ?></h2></div>
  <div><?= $part('site/faqs', ['faqs' => $ai['faqs']]) ?></div>
</div></section>
<?php endif ?>
<?= $part('site/quote', ['quote' => $ai['quote'], 'button' => $ai['quote_button'], 'to' => '/contact']) ?>
