<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Espace de Claire — c-claire.fr</title>
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<script src="<?= asset('js/admin.js') ?>" defer></script>
</head>
<body>
<?php if (!empty($_SESSION['auth'])): ?>
<header class="a-top">
  <a class="a-brand" href="/admin"><span>CK</span> Espace de Claire</a>
  <nav class="a-nav" aria-label="Administration">
    <a href="/admin"<?= $nav === 'dashboard' ? ' aria-current="page"' : '' ?>>Tableau de bord</a>
    <a href="/admin/demandes"<?= in_array($nav, ['leads', 'lead'], true) ? ' aria-current="page"' : '' ?>>Demandes</a>
    <a href="/admin/contenu/accueil"<?= $nav === 'form' ? ' aria-current="page"' : '' ?>>Textes</a>
    <a href="/admin/photos"<?= $nav === 'photos' ? ' aria-current="page"' : '' ?>>Photos</a>
    <a href="/" target="_blank" rel="noopener">Voir le site ↗</a>
  </nav>
  <form method="post" action="/admin/deconnexion"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="a-link" type="submit">Se déconnecter</button></form>
</header>
<?php endif; ?>
<main class="a-main">
  <?php if (!empty($flash)): ?><p class="a-flash a-flash--<?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></p><?php endif; ?>
  <?= $content ?>
</main>
</body>
</html>
