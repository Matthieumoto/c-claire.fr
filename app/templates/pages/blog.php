<?php
/** Liste des articles publiés. */
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Blog</li></ol></nav>
  <p class="eyebrow">Questions d'acheteurs et de vendeurs</p>
  <h1 class="page-hero__title">Le blog de Claire</h1>
</header>

<section class="section section--compact">
  <div class="wrap prose">
    <?php if (!$articles): ?>
    <p>Les premiers articles arrivent bientôt.</p>
    <?php endif; ?>
    <?php foreach ($articles as $a): ?>
    <h2><a href="/blog/<?= e($a['slug']) ?>"><?= e($a['titre']) ?></a></h2>
    <p><?= e($a['description']) ?></p>
    <p><time datetime="<?= e($a['date']) ?>"><?= e(date_fr(strtotime($a['date']))) ?></time></p>
    <?php endforeach; ?>
  </div>
</section>
