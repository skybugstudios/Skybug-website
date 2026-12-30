<p class="sub">Open <code>storage/setup-key.txt</code> in your hosting file manager and copy the key from it. This proves the website is yours.</p>
<?= $part('admin/input', ['name' => 'key', 'label' => 'Setup key']) ?>
<?= $part('admin/input', ['name' => 'name', 'label' => 'Your name', 'auto' => 'name', 'value' => $old['name']]) ?>
<?= $part('admin/input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'auto' => 'username', 'value' => $old['email']]) ?>
<?= $part('admin/input', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'new-password', 'help' => 'At least 10 characters.']) ?>
<button class="btn main full">Create account</button>
