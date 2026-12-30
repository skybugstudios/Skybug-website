<?php $handle = '@' . basename((string) parse_url($site['instagram'], PHP_URL_PATH)) ?>
<?= $part('site/phead', ['s' => $contact]) ?>
<section class="band" style="padding-top:20px"><div class="wrap two" style="align-items:start">
  <form class="brief" id="brief" data-greeting="<?= $e($contact['greeting']) ?>">
    <label for="nm"><?= $e($contact['name_label']) ?></label><input id="nm" autocomplete="name">
    <label for="co"><?= $e($contact['company_label']) ?></label><input id="co" autocomplete="organization">
    <span class="lb" id="pl"><?= $e($contact['need_label']) ?></span><div class="pills" id="pills" role="group" aria-labelledby="pl"><?php foreach ($services['items'] as $s): ?><button type="button" class="chip" aria-pressed="false"><?= $e($s['title']) ?></button><?php endforeach ?></div>
    <span class="lb" id="bl"><?= $e($contact['stage_label']) ?></span><div class="pills" id="budget" role="group" aria-labelledby="bl"><?php foreach ($contact['stages'] as $s): ?><button type="button" class="chip" aria-pressed="false"><?= $e($s) ?></button><?php endforeach ?></div>
    <label for="msg"><?= $e($contact['message_label']) ?></label><textarea id="msg" placeholder="<?= $e($contact['message_hint']) ?>"></textarea>
    <a class="btn y send" id="send" href="https://wa.me/<?= $e($site['whatsapp']) ?>"><?= $e($contact['button']) ?> <i>→</i></a>
    <p class="note"><?= $e($contact['note']) ?></p>
  </form>
  <div>
    <div class="info">
      <p><small>Studio</small><?= $e("{$site['street']}, {$site['city']} {$site['postal_code']}") ?></p>
      <p><small>Email</small><a href="mailto:<?= $e($site['email']) ?>"><?= $e($site['email']) ?></a></p>
      <p><small>Phone / WhatsApp</small><a href="https://wa.me/<?= $e($site['whatsapp']) ?>"><?= $e($site['phone']) ?></a></p>
      <?php if ($site['instagram'] !== ''): ?><p><small>Instagram</small><a href="<?= $e($site['instagram']) ?>"><?= $e($handle) ?></a></p><?php endif ?>
    </div>
    <?= $part('site/faqs', ['faqs' => $contact['faqs']]) ?>
  </div>
</div></section>
