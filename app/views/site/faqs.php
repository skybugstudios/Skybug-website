<?php foreach ($faqs as $f): ?><details><summary><?= $e($f['question']) ?></summary><p><?= nl2br($e($f['answer'])) ?></p></details>
<?php endforeach ?>
