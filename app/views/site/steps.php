<ol class="steps">
  <?php foreach ($steps as $s): ?><li><b><?= $e($s['title']) ?></b><span><?= $e($s['text']) ?></span></li>
  <?php endforeach ?>
</ol>
