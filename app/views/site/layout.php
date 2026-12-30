<?php
use Skybug\Seo;
$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
$nav = ['work' => $site['nav_work'], 'services' => $site['nav_services'], 'skybug-ai' => $site['nav_ai'], 'about' => $site['nav_about'], 'contact' => $site['nav_contact']];
$inner = $page !== 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($meta['title']) ?></title>
<?php if ($meta['noindex']): ?><meta name="robots" content="noindex">
<?php endif; if ($meta['description'] !== ''): ?><meta name="description" content="<?= $e($meta['description']) ?>">
<meta property="og:description" content="<?= $e($meta['description']) ?>">
<?php endif; if ($seo['keywords']): ?><meta name="keywords" content="<?= $e(implode(', ', $seo['keywords'])) ?>">
<?php endif; if ($meta['canonical'] !== ''): ?><link rel="canonical" href="<?= $e($meta['canonical']) ?>">
<meta property="og:url" content="<?= $e($meta['canonical']) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= $e($site['name']) ?>">
<meta property="og:locale" content="en_IN">
<meta property="og:title" content="<?= $e($meta['title']) ?>">
<meta property="og:image" content="<?= $e($meta['image']) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if ($seo['google_verification'] !== ''): ?><meta name="google-site-verification" content="<?= $e($seo['google_verification']) ?>">
<?php endif; if ($seo['bing_verification'] !== ''): ?><meta name="msvalidate.01" content="<?= $e($seo['bing_verification']) ?>">
<?php endif; ?>
<meta name="theme-color" content="#050505">
<link rel="icon" href="<?= $e($asset($site['favicon'])) ?>">
<link rel="preload" href="/assets/fonts/urbanist-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= $e($asset('/assets/css/site.css')) ?>">
<?php foreach ($data as $block): ?><script type="application/ld+json"><?= json_encode($block, $json) ?></script>
<?php endforeach; if ($seo['ga_id'] !== ''): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= $e($seo['ga_id']) ?>"></script>
<script defer src="<?= $e($asset('/assets/js/analytics.js')) ?>" data-id="<?= $e($seo['ga_id']) ?>"></script>
<?php endif; ?>
<script defer src="<?= $e($asset('/assets/js/site.js')) ?>"></script>
</head>
<body data-page="<?= $e($page) ?>" data-work="<?= $e(implode(',', array_column($work['categories'], 'slug'))) ?>" data-three="<?= $e($asset('/assets/js/three.min.js')) ?>">
<a class="skip" href="#main">Skip to content</a>
<div class="prog" id="prog"></div>
<div class="curtain" id="curtain" aria-hidden="true"><img src="<?= $e($asset($site['logo'])) ?>" alt=""></div>
<nav id="nav" aria-label="Main">
  <a class="logo" href="/"><img src="<?= $e($asset($site['logo'])) ?>" alt="<?= $e($site['name']) ?>" width="103" height="44"></a>
  <ul>
    <?php foreach ($nav as $key => $label): ?><li><a href="<?= $e(Seo::PATHS[$key]) ?>"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= $e($label) ?></a></li><?php endforeach ?>

    <li><a class="btn y" href="/contact"><?= $e($site['nav_button']) ?></a></li>
  </ul>
</nav>
<main id="main">
<?= $part('site/' . $page) ?>
</main>
<footer><div class="wrap">
  <div class="fgrid">
    <div><img class="flogo" src="<?= $e($asset($site['logo'])) ?>" alt="<?= $e($site['name']) ?>" loading="lazy" width="170" height="73"><h2 class="fline"><?= $e($site['footer_title']) ?></h2></div>
    <div><p class="small">Studio</p><ul><li><?= $e($site['footer_place']) ?></li><li><a href="/work"><?= $e($site['nav_work']) ?></a></li><li><a href="/services"><?= $e($site['nav_services']) ?></a></li><li><a href="/about"><?= $e($site['nav_about']) ?></a></li></ul></div>
    <div><p class="small">Follow</p><ul><?php foreach (['YouTube' => 'youtube', 'Instagram' => 'instagram', 'LinkedIn' => 'linkedin', 'Facebook' => 'facebook'] as $label => $k): if ($site[$k] !== ''): ?><li><a href="<?= $e($site[$k]) ?>" rel="noopener"><?= $label ?></a></li><?php endif; endforeach ?></ul></div>
    <div><p class="small">Say hello</p><ul><li><a href="mailto:<?= $e($site['email']) ?>"><?= $e($site['email']) ?></a></li><li><a href="https://wa.me/<?= $e($site['whatsapp']) ?>">WhatsApp</a></li></ul></div>
  </div>
  <div class="legal"><span><?= $e(str_replace('{year}', date('Y'), $site['copyright'])) ?></span><span><?= $e($site['footer_note']) ?></span></div>
</div></footer>
</body>
</html>
