<p class="lead"><?= $e($section['summary']) ?></p>
<script type="application/json" id="editor-data"><?= json_encode($editor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<form id="editor" novalidate></form>
<noscript><p class="notice bad">Turn on JavaScript to edit the website.</p></noscript>
<?php $live = $hosted ? 'Saved changes reach visitors within 15 minutes' : 'All changes are live' ?>
<div class="savebar" id="savebar" data-live="<?= $e($live) ?>" data-saved="<?= $hosted ? 'Saved. Visitors see it within 15 minutes.' : 'Saved. Your changes are live.' ?>"><span id="state" role="status"><?= $e($live) ?></span><button class="btn main" id="save" type="submit" form="editor" title="Save changes (Ctrl+S)"><?= $part('admin/icon', ['name' => 'check']) ?><span>Save changes</span></button></div>
