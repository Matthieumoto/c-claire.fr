<?php
/** Article du blog : une question par titre, réponse directe dessous. */
?>
<header class="page-hero page-hero--blog wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li><a href="/blog">Blog</a></li><li aria-current="page"><?= e($a['titre']) ?></li></ol></nav>
  <p class="eyebrow"><time datetime="<?= e($a['date']) ?>"><?= e(date_fr(strtotime($a['date']))) ?></time></p>
  <h1 class="page-hero__title"><?= e($a['titre']) ?></h1>
</header>

<article class="section section--compact blog-article">
  <div class="wrap prose">
    <?php if ($illu = App\Blog::illustration($a)): ?>
    <figure class="blog-photo"><img src="<?= e($illu['url']) ?>" alt="<?= e($illu['alt']) ?>" width="960" height="640"></figure>
    <?php elseif ($photo = App\Blog::photo($a)): ?>
    <?= picture($photo['stem'], '(min-width: 800px) 680px, 100vw', $photo['alt'], ['class' => 'blog-photo', 'loading' => 'eager', 'width' => 1200, 'height' => 800]) ?>
    <?php endif; ?>
    <?= App\Blog::html($a['intro'] ?? null) ?>
    <?php if ($schema = App\Blog::schema($a)): ?>
    <figure class="blog-schema"><img src="<?= e($schema['url']) ?>" alt="<?= e($schema['alt']) ?>" loading="lazy"></figure>
    <?php endif; ?>
    <?php foreach ($a['questions'] as $q): ?>
    <h2><?= e($q['question']) ?></h2>
    <?= App\Blog::html($q['reponse']) ?>
    <?php endforeach; ?>
    <h2>Sources</h2>
    <ol>
      <?php foreach ($a['sources'] as $s): ?>
      <li><a href="<?= e($s['url']) ?>" rel="noopener"><?= e($s['titre']) ?></a></li>
      <?php endforeach; ?>
    </ol>
    <p>Par <a href="/claire" rel="author">Claire KREMER</a></p>
  </div>
</article>

<section class="section section--final" aria-labelledby="t-fin">
  <div class="wrap final">
    <h2 class="final__title" id="t-fin">Un projet dans l'Aube&nbsp;?</h2>
    <p class="lead">Une estimation offerte, sur place.</p>
    <div class="final__actions">
      <a class="btn btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
      <a class="btn btn--ghost btn--large" href="/contact"><span>Contacter Claire</span></a>
    </div>
  </div>
</section>
