<?php $mine = $form === 'password' ? $errors : []; $new = $form === 'add' ? $errors : [] ?>
<div class="cards two">
<section class="card"><h2>Change your password</h2>
  <form method="post" action="/admin/account/password"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="username" value="<?= $e($user['email']) ?>" autocomplete="username">
    <?= $part('admin/input', ['name' => 'current', 'label' => 'Current password', 'type' => 'password', 'auto' => 'current-password', 'errors' => $mine]) ?>
    <?= $part('admin/input', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'auto' => 'new-password', 'errors' => $mine, 'help' => 'At least 10 characters.']) ?>
    <button class="btn main">Change password</button></form>
</section>
<section class="card"><h2>Add a person</h2><p class="sub">Everyone here can edit the whole website and manage people.</p>
  <form method="post" action="/admin/account/add"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <?= $part('admin/input', ['name' => 'name', 'label' => 'Name', 'value' => $old['name'] ?? '', 'errors' => $new]) ?>
    <?= $part('admin/input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $old['email'] ?? '', 'errors' => $new]) ?>
    <?= $part('admin/input', ['name' => 'password', 'id' => 'new-person-password', 'label' => 'Password', 'type' => 'password', 'auto' => 'new-password', 'errors' => $new, 'help' => 'At least 10 characters. Share it with them privately.']) ?>
    <button class="btn main">Add person</button></form>
</section>
</div>
<section class="card"><h2>People</h2><?php if (isset($errors['remove'])): ?><p class="notice bad" role="alert"><?= $e($errors['remove']) ?></p><?php endif ?>
<ul class="log wide"><?php foreach ($people as $p): ?><li><span class="av" aria-hidden="true"><?= $e(mb_substr($p['name'], 0, 1)) ?></span><div><b><?= $e($p['name']) ?></b><small><?= $e($p['email']) ?></small></div>
<?php if ($p['id'] === $user['id']): ?><span class="pill">You</span><?php else: ?><form method="post" action="/admin/account/remove" data-confirm="Remove <?= $e($p['name']) ?>? They won’t be able to sign in."><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($p['id']) ?>"><button class="btn danger"><?= $part('admin/icon', ['name' => 'trash']) ?><span>Remove</span></button></form><?php endif ?></li><?php endforeach ?></ul></section>
