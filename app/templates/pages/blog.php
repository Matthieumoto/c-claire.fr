<?php
/** Liste des articles publiés. */
?>
<header class="page-hero page-hero--blog wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Blog</li></ol></nav>
  <p class="eyebrow">Questions d'acheteurs et de vendeurs</p>
  <h1 class="page-hero__title">Le blog de Claire</h1>
</header>

<section class="section section--compact">
  <div class="wrap">
    <?php if (!$articles): ?>
    <p>Les premiers articles arrivent bientôt.</p>
    <?php endif; ?>
    <ul class="blog-grid">
      <?php foreach ($articles as $i => $a): ?>
      <li class="blog-card">
        <?php if ($illu = App\Blog::illustration($a)): ?>
        <img class="blog-card__media" src="<?= e($illu['url']) ?>" alt="<?= e($illu['alt']) ?>" loading="<?= $i < 2 ? 'eager' : 'lazy' ?>" width="960" height="640">
        <?php elseif ($photo = App\Blog::photo($a)): ?>
        <?= picture($photo['stem'], '(min-width: 1100px) 380px, (min-width: 720px) 46vw, 92vw', $photo['alt'], ['class' => 'blog-card__media', 'loading' => $i < 2 ? 'eager' : 'lazy', 'width' => 600, 'height' => 400]) ?>
        <?php elseif ($schema = App\Blog::schema($a)): ?>
        <img class="blog-card__media blog-card__media--schema" src="<?= e($schema['url']) ?>" alt="<?= e($schema['alt']) ?>" loading="lazy" width="600" height="400">
        <?php endif; ?>
        <p class="blog-card__date"><time datetime="<?= e($a['date']) ?>"><?= e(date_fr(strtotime($a['date']))) ?></time></p>
        <h2 class="blog-card__title"><a href="/blog/<?= e($a['slug']) ?>"><?= e($a['titre']) ?></a></h2>
        <p><?= e($a['description']) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
