<!DOCTYPE html>
<html lang="en"><head><?= $part('admin/head') ?></head>
<body class="door"><main class="card"><img src="/assets/img/logo.png" alt="Skybug Films" width="132" height="56" class="on-light"><img src="/assets/img/logo-light.png" alt="" width="132" height="56" class="on-dark"><h1><?= $e($title) ?></h1>
<?php if (isset($errors['form'])): ?><p class="notice bad" role="alert"><?= $e($errors['form']) ?></p><?php endif ?>
<form method="post" action="/admin/<?= $e($template) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
<?= $part('admin/' . $template) ?>
</form></main></body></html>
