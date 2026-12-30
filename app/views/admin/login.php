<?= $part('admin/input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'auto' => 'username', 'value' => $old['email']]) ?>
<?= $part('admin/input', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'current-password']) ?>
<button class="btn main full">Sign in</button>
