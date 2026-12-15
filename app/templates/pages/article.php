<?php
/** Article du blog : une question par titre, réponse directe dessous. */
?>
<header class="page-hero page-hero--blog wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li><a href="/blog">Blog</a></li><li aria-current="page"><?= e($a['titre']) ?></li></ol></nav>
  <p class="eyebrow"><time datetime="<?= e($a['date']) ?>"><?= e(date_fr(strtotime($a['date']))) ?></time></p>
  <h1 class="page-hero__title"><?= e($a['titre']) ?></h1>
</header>

<article class="section section--compact blog-article">
  <div class="wrap">
    <?php if ($photo = App\Blog::photo($a)): ?>
    <?= picture($photo['stem'], '(min-width: 1100px) 1300px, 100vw', $photo['alt'], ['class' => 'blog-photo', 'loading' => 'eager', 'width' => 1200, 'height' => 800]) ?>
    <?php endif; ?>
    <div class="blog-layout">
      <div class="prose">
        <?= App\Blog::html($a['intro'] ?? null) ?>
        <?php if ($schema = App\Blog::schema($a)): ?>
        <figure class="blog-schema"><img src="<?= e($schema['url']) ?>" alt="<?= e($schema['alt']) ?>" loading="lazy"></figure>
        <?php endif; ?>
        <?php foreach ($a['questions'] as $i => $q): ?>
        <h2 id="q<?= $i + 1 ?>"><?= e($q['question']) ?></h2>
        <?= App\Blog::html($q['reponse']) ?>
        <?php endforeach; ?>
        <h2 id="sources">Sources</h2>
        <ol>
          <?php foreach ($a['sources'] as $s): ?>
          <li><a href="<?= e($s['url']) ?>" rel="noopener"><?= e($s['titre']) ?></a></li>
          <?php endforeach; ?>
        </ol>
        <p>Par <a href="/claire" rel="author">Claire KREMER</a></p>
      </div>
      <aside class="blog-aside" aria-label="Autour de l'article">
        <nav class="blog-toc" aria-label="Dans cet article">
          <p class="eyebrow">Dans cet article</p>
          <ol>
            <?php foreach ($a['questions'] as $i => $q): ?>
            <li><a href="#q<?= $i + 1 ?>"><?= e($q['question']) ?></a></li>
            <?php endforeach; ?>
            <li><a href="#sources">Sources</a></li>
          </ol>
        </nav>
        <div class="blog-cta">
          <?= picture('claire/claire-avatar', '72px', '', ['width' => 72, 'height' => 72, 'class' => 'blog-cta__avatar']) ?>
          <p class="blog-cta__title">Un projet dans l'Aube&nbsp;?</p>
          <p>Claire KREMER estime votre bien sur place, gratuitement.</p>
          <a class="btn" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
          <a class="btn btn--ghost" href="/contact"><span>Contacter Claire</span></a>
        </div>
      </aside>
    </div>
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
