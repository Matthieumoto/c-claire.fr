<?php
/** @var array $seo @var array $site @var string $content @var string $page */
$robots = $seo['robots'] ?? ($seo['noindex'] ? 'noindex, nofollow' : 'index, follow, max-image-preview:large');
?>
<!doctype html>
<html lang="fr" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<script>document.documentElement.className='js'</script>
<title><?= e($seo['title']) ?></title>
<meta name="description" content="<?= e($seo['description']) ?>">
<link rel="canonical" href="<?= e($seo['canonical']) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<meta name="theme-color" content="#F2EEE6">
<meta name="format-detection" content="telephone=no">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="Claire KREMER — Immobilier à Romilly-sur-Seine">
<meta property="og:type" content="<?= e($seo['type']) ?>">
<meta property="og:title" content="<?= e($seo['title']) ?>">
<meta property="og:description" content="<?= e($seo['description']) ?>">
<meta property="og:url" content="<?= e($seo['canonical']) ?>">
<meta property="og:image" content="<?= e($seo['image']) ?>">
<meta property="og:image:alt" content="<?= e($seo['imageAlt']) ?>">
<?php if (!empty($seo['imageWidth'])): ?>
<meta property="og:image:width" content="<?= (int) $seo['imageWidth'] ?>">
<meta property="og:image:height" content="<?= (int) $seo['imageHeight'] ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($seo['title']) ?>">
<meta name="twitter:description" content="<?= e($seo['description']) ?>">
<meta name="twitter:image" content="<?= e($seo['image']) ?>">
<link rel="preload" href="/assets/fonts/newsreader-display.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/schibsted-grotesk.woff2" as="font" type="font/woff2" crossorigin>
<?php if (!empty($heroPreload)): ?>
<link rel="preload" as="image" type="image/avif" fetchpriority="high"
      imagesrcset="<?= e(implode(', ', array_map(fn ($w) => img_base('lieux/romilly-villa')[1] . '-' . $w . '.avif ' . $w . 'w', img_widths('lieux/romilly-villa')))) ?>"
      imagesizes="(min-width: 960px) 46vw, 100vw">
<?php endif; ?>
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<script type="module" src="<?= asset('js/app.js') ?>"></script>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<?php foreach ($seo['jsonld'] as $ld): ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach; ?>
</head>
<body data-page="<?= e($page ?? '') ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?= App\View::partial('partials/header', ['site' => $site, 'page' => $page ?? '']) ?>
<main id="contenu" tabindex="-1">
<?= $content ?>
</main>
<?= App\View::partial('partials/footer', ['site' => $site]) ?>
<?php if (($page ?? '') !== 'bien'): ?>
<?= App\View::partial('partials/action-bar', ['site' => $site, 'page' => $page ?? '']) ?>
<?php endif; ?>
</body>
</html>
