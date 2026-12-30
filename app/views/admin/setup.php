<?php if (!$hosted): ?><p class="sub">Open <code>storage/setup-key.txt</code> in your hosting file manager and copy the key from it. This proves the website is yours.</p>
<?php elseif ($keySet): ?><p class="sub">Enter the <code>SKYBUG_SETUP_KEY</code> you set in Vercel. This proves the website is yours.</p>
<?php else: ?><p class="notice bad" role="alert">First choose a setup key. In Vercel, open this project’s Settings, then Environment Variables. Add <code>SKYBUG_SETUP_KEY</code> with at least 16 characters, then redeploy.</p><?php endif ?>
<?= $part('admin/input', ['name' => 'key', 'label' => 'Setup key']) ?>
<?= $part('admin/input', ['name' => 'name', 'label' => 'Your name', 'auto' => 'name', 'value' => $old['name']]) ?>
<?= $part('admin/input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'auto' => 'username', 'value' => $old['email']]) ?>
<?= $part('admin/input', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'new-password', 'help' => 'At least 10 characters.']) ?>
<button class="btn main full">Create account</button>
