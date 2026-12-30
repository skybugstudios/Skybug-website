<p class="lead"><?= $e($section['summary']) ?></p>
<script type="application/json" id="editor-data"><?= json_encode($editor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<form id="editor" novalidate></form>
<noscript><p class="notice bad">Turn on JavaScript to edit the website.</p></noscript>
<div class="savebar" id="savebar"><span id="state" role="status">All changes are live</span><button class="btn main" id="save" type="submit" form="editor" title="Save changes (Ctrl+S)"><?= $part('admin/icon', ['name' => 'check']) ?><span>Save changes</span></button></div>
