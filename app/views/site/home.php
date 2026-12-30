<?php
use Skybug\Film;
use Skybug\Video;
$reel = Video::parse($home['reel_video']);
$ig = $site['instagram'];
$spots = [[0, 4, 24, .5], [30, 30, 16, .9], [52, 0, 22, .35], [8, 60, 17, .75], [46, 62, 22, .6], [78, 22, 18, 1.1]];
$films = $featured['items'];
$cases = array_slice($films, 0, 8);
?>
<header class="hero" id="hero">
  <div class="fallback" aria-hidden="true"></div>
  <canvas id="fluid" aria-hidden="true"></canvas>
  <div class="veil" aria-hidden="true"></div>
  <div class="in">
    <h1><?= $e($home['hero_title']) ?></h1>
    <p><?= $e($home['hero_text']) ?></p>
    <a class="playr" href="#reel" aria-label="Jump to the showreel"><svg width="26" height="26" viewBox="0 0 20 20" aria-hidden="true"><path d="M6 3l11 7-11 7z" fill="#fff"/></svg></a>
  </div>
  <span class="hint"><?= $e($home['hero_hint']) ?></span>
</header>

<section class="reel-pin" id="reel" aria-label="Showreel">
  <div class="reel-stick"><div class="reel" id="reelBox"<?php if ($reel): ?> data-reel="<?= $e($reel->embed()) ?>" data-reel-kind="<?= $e($reel->kind) ?>"<?php endif ?>>
    <div id="shots" aria-hidden="true"><?php foreach ($cases as $i => $f): $still = Film::still($f) ?><div class="shot" style="--g:linear-gradient(135deg,<?= $e($f['gradient']) ?>);animation-delay:<?= $i * 4 ?>s"><?php if ($still !== ''): ?><img src="<?= $e($asset($still)) ?>" alt="" loading="lazy" decoding="async"><?php endif ?><span><b><?= $e($f['title']) ?></b><small><?= $e($f['format']) ?></small></span></div><?php endforeach ?></div>
    <canvas class="grain" id="grain" width="160" height="160" aria-hidden="true"></canvas>
    <div class="reel-title"><h2 id="reelTitle"><?= $e($home['reel_title']) ?></h2></div>
    <?php if ($reel): ?><a class="reel-play" id="reelPlay"<?= Film::link(['title' => $home['reel_title'], 'video' => $reel->url]) ?>><i>▶</i> Play with sound</a><?php endif ?>
    <div class="bar" aria-hidden="true"><span><i></i>Now playing</span><span id="tc">00:00:00</span></div>
    <div class="track" aria-hidden="true"><b id="trk"></b></div>
  </div></div>
</section>

<section class="band float" id="floatSec"><div class="wrap">
  <div class="intro">
    <p class="lab"><?= $e($home['intro_label']) ?></p>
    <h2><?= $e($home['intro_title']) ?></h2>
    <p class="lede" style="margin-left:auto"><?= $e($home['intro_text']) ?></p>
  </div>
  <div class="flset" id="flset">
    <?php foreach (array_slice($films, 0, count($spots)) as $i => $f): [$l, $t, $w, $s] = $spots[$i]; $href = Film::href($f, $ig); $still = Film::still($f); $tag = $href !== '' ? 'a' : 'div' ?>
    <<?= $tag ?> class="fl"<?php if ($href !== ''): ?><?= Film::link($f, $ig) ?><?php endif ?> data-s="<?= $s ?>" style="--g:linear-gradient(135deg,<?= $e($f['gradient']) ?>);left:<?= $l ?>%;top:<?= $t ?>%;width:<?= $w ?>%;aspect-ratio:<?= $i % 2 ? '4/5' : '16/10' ?>"><?php if ($still !== ''): ?><img src="<?= $e($asset($still)) ?>" alt="" loading="lazy" decoding="async"><?php endif ?><b><?= $e($f['title']) ?></b></<?= $tag ?>>
    <?php endforeach ?>
  </div>
  <div class="statement">
    <h2><?= $e($home['statement_title']) ?></h2>
    <p class="lede"><?= $e($home['statement_text']) ?></p>
  </div>
</div></section>

<?php if ($home['stats']): ?>
<section class="band" style="padding-top:0"><hr class="glowline"><div class="wrap">
  <div class="stats">
    <?php foreach ($home['stats'] as $n): ?><div class="stat num"><b data-n="<?= $e($n['number']) ?>" data-s="<?= $e($n['suffix']) ?>"><?= $e($n['number'] . $n['suffix']) ?></b><span><?= $e($n['label']) ?></span></div>
    <?php endforeach ?>
  </div>
</div></section>
<?php endif ?>

<section class="band" style="padding-inline:0;background:var(--b2)"><div class="wrap" style="padding:0 max(5vw,20px)">
  <p class="lab"><?= $e($home['cases_label']) ?></p><h2><?= $e($home['cases_title']) ?></h2>
</div>
  <div class="cases" style="margin-top:48px">
    <div class="ctrack" id="ctrack" tabindex="0" role="region" aria-label="Case studies">
      <?php foreach ($cases as $f): $href = Film::href($f, $ig); $still = Film::still($f); $tag = $href !== '' ? 'a' : 'div' ?>
      <article class="case"><div class="in"><h3><?= $e($f['title']) ?> — <?= $e($f['line']) ?></h3><div class="cols"><p><?= $e($f['story']) ?></p><p><?= $e($f['format']) ?> by <?= $e($site['name']) ?>, from idea to final grade.</p></div><<?= $tag ?> class="img"<?php if ($href !== ''): ?><?= Film::link($f, $ig) ?><?php endif ?> style="--g:linear-gradient(120deg,<?= $e($f['gradient']) ?>)"><?php if ($still !== ''): ?><img src="<?= $e($asset($still)) ?>" alt="" loading="lazy" decoding="async"><?php endif; if ($href !== ''): ?><span><?= Film::hasVideo($f) ? 'Watch the film' : 'See us on Instagram' ?> <i>▶</i></span><?php endif ?></<?= $tag ?>></div></article>
      <?php endforeach ?>
    </div>
    <div class="cnav"><button class="arr" id="cprev" type="button" aria-label="Previous project">←</button><div class="dots" id="cdots"><?php foreach ($cases as $i => $f): ?><button type="button" aria-label="Show <?= $e($f['title']) ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"></button><?php endforeach ?></div><button class="arr" id="cnext" type="button" aria-label="Next project">→</button></div>
  </div>
  <div class="wrap" style="padding:0 max(5vw,20px);margin-top:56px;display:flex;gap:14px;flex-wrap:wrap;justify-content:center"><a class="btn" href="/work"><?= $e($home['cases_work_button']) ?> <i>→</i></a><a class="btn" href="/services"><?= $e($home['cases_services_button']) ?> <i>→</i></a></div>
</section>

<section class="band"><div class="wrap">
  <?= $part('site/heading', ['label' => $home['formats_label'], 'title' => $home['formats_title'], 'text' => $home['formats_text']]) ?>
  <div class="segs" id="segs">
    <?php foreach ($work['categories'] as $i => $c): $n = count($c['films']) ?><a class="seg" href="/work#<?= $e($c['slug']) ?>"><small><?= $two($i + 1) ?></small><i>↗</i><b><?= $e($c['name']) ?></b><span><?= $n ? $n . ' film' . ($n > 1 ? 's' : '') : 'Reel coming soon' ?></span></a>
    <?php endforeach ?>
  </div>
</div></section>

<section class="band aiband"><div class="grid" aria-hidden="true"></div><div class="wrap">
  <div><p class="lab"><?= $e($home['ai_label']) ?></p><h2><?= $e($home['ai_title']) ?> <em><?= $e($home['ai_title_glow']) ?></em></h2>
  <p class="lede"><?= $e($home['ai_text']) ?></p>
  <div class="tags"><?php foreach ($home['ai_tags'] as $t): ?><span><?= $e($t) ?></span><?php endforeach ?></div></div>
  <p><a class="btn y" href="/skybug-ai"><?= $e($home['ai_button']) ?> <i>→</i></a></p>
</div></section>

<section class="band"><div class="wrap">
  <?= $part('site/heading', ['label' => $home['services_label'], 'title' => $home['services_title'], 'text' => $home['services_text']]) ?>
  <ul class="slist">
    <?php foreach ($services['items'] as $i => $s): ?><li><a href="/services"><span class="n"><?= $two($i + 1) ?></span><span class="t"><?= $e($s['title']) ?></span><span class="d"><?= $e($s['text']) ?></span></a></li>
    <?php endforeach ?>
  </ul>
</div></section>

<?php if ($bts['items']): ?>
<section class="band" style="background:var(--b2)"><div class="wrap">
  <?= $part('site/heading', ['label' => $home['bts_label'], 'title' => $home['bts_title'], 'text' => $home['bts_text']]) ?>
  <?= $part('site/bts') ?>
</div></section>
<?php endif ?>

<section class="band"><div class="wrap">
  <?= $part('site/heading', ['label' => $home['clients_label'], 'title' => $home['clients_title'], 'text' => $home['clients_text']]) ?>
  <?= $part('site/logos') ?>
</div></section>

<?= $part('site/quote', ['quote' => $home['quote']]) ?>
<section class="band cta"><div class="wrap">
  <p class="lab"><?= $e($home['cta_label']) ?></p>
  <h2><?= $e($home['cta_title']) ?></h2>
  <p class="lede"><?= $e($home['cta_text']) ?></p>
  <a class="btn y" href="/contact"><?= $e($home['cta_button']) ?> <i>→</i></a>
</div></section>
