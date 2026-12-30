<?= $part('site/phead', ['s' => $services]) ?>
<section class="band" style="padding-top:20px"><div class="wrap" style="border-top:1px solid var(--line)">
  <?php foreach ($services['items'] as $i => $s): ?><div class="svc"><span class="n"><?= $two($i + 1) ?></span><h2><?= $e($s['title']) ?></h2><div><p><?= $e($s['text']) ?></p><small><?= $e($s['detail']) ?></small></div></div>
  <?php endforeach ?>
</div></section>
<hr class="glowline">
<section class="band"><div class="wrap">
  <p class="lab"><?= $e($services['process_label']) ?></p><h2><?= $e($services['process_title']) ?></h2>
  <?= $part('site/steps', ['steps' => $services['steps']]) ?>
</div></section>
<?= $part('site/quote', ['quote' => $services['quote'], 'button' => $services['button'], 'to' => '/contact']) ?>
