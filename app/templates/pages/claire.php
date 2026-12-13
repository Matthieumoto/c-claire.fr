<?php
$c = $site['claire'];
$annees = App\Content::annees();
?>
<section class="claire-hero" aria-labelledby="t-claire">
  <div class="wrap claire-hero__grid">
    <div class="claire-hero__text">
      <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Claire</li></ol></nav>
      <p class="eyebrow"><?= e($site['identite']['statut']) ?> · réseau <?= e($site['identite']['reseau']) ?></p>
      <h1 class="page-hero__title" id="t-claire"><?= e($c['titre']) ?></h1>
      <p class="lead page-hero__lead"><?= e($c['sousTitre']) ?></p>
      <p class="lead spaced"><?= e($c['intro']) ?></p>
      <dl class="figure">
        <dt>Dans les métiers de l'immobilier depuis <?= (int) $site['identite']['depuis'] ?></dt>
        <dd><span data-count="<?= $annees ?>"><?= $annees ?></span> ans</dd>
      </dl>
    </div>
    <div class="claire-hero__media">
      <?= picture('claire/claire-buste', '(min-width: 960px) 40vw, 90vw', 'Portrait de Claire KREMER, souriante, en blazer bleu marine', ['loading' => 'eager', 'fetchpriority' => 'high', 'width' => 1576, 'height' => 1970, 'jpg' => false]) ?>
    </div>
  </div>
</section>

<section class="section" aria-label="Parcours et méthode">
  <div class="wrap">
    <?php foreach ($c['chapitres'] as $i => $ch): ?>
    <article class="chapter">
      <header class="chapter__head reveal">
        <p class="chapter__num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></p>
        <h2 class="chapter__title"><?= e($ch['titre']) ?></h2>
      </header>
      <div class="chapter__body">
        <?php if (!empty($ch['citation'])): ?><blockquote class="chapter__quote reveal"><p><?= e($ch['citation']) ?></p></blockquote><?php endif; ?>
        <p class="chapter__text reveal"><?= e($ch['texte']) ?></p>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<?php $v = $site['video'] ?? []; if (!empty($v['presentation'])): ?>
<section class="section section--stone" aria-labelledby="t-video">
  <div class="wrap romilly">
    <div class="romilly__text">
      <p class="eyebrow">En vidéo</p>
      <h2 class="h2" id="t-video">Romilly, en une minute.</h2>
      <p class="lead">Pourquoi j'aime cette ville, et ce que je m'engage à faire pour chacun de mes clients.</p>
    </div>
    <?= App\View::partial('partials/video', ['url' => $v['presentation'], 'title' => $v['presentationTitre'] ?? 'Claire KREMER', 'duration' => $v['presentationDuree'] ?? null, 'transcript' => $v['transcription'] ?? null, 'poster' => 'video/presentation', 'id' => 'video-claire']) ?>
  </div>
</section>
<?php endif; ?>

<section class="section section--ink" aria-labelledby="t-engagements">
  <div class="wrap">
    <header class="section-head">
      <p class="eyebrow eyebrow--light reveal">Trois engagements</p>
      <h2 class="h2 reveal" id="t-engagements">Ce que vous pouvez attendre de moi.</h2>
    </header>
    <ul class="engagements">
      <?php foreach ($c['engagements'] as $eng): ?>
      <li class="reveal"><strong><?= e($eng['titre']) ?></strong><span><?= e($eng['texte']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php if (!empty($c['questions'])): ?>
<section class="section" aria-labelledby="t-questions">
  <div class="wrap">
    <header class="section-head"><p class="eyebrow">Questions à Claire</p><h2 class="h2" id="t-questions">En quelques mots.</h2></header>
    <dl class="qa">
      <?php foreach ($c['questions'] as $qa): ?>
      <div class="reveal"><dt><?= e($qa['q']) ?></dt><dd><?= e($qa['r']) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>
<?php endif; ?>

<section class="section section--stone" aria-labelledby="t-reseau">
  <div class="wrap network">
    <div>
      <p class="eyebrow">Le réseau</p>
      <h2 class="h2" id="t-reseau">Indépendante, au sein du réseau Joya.</h2>
    </div>
    <div class="prose">
      <p>J'exerce au sein du réseau Joya, rattachée à l'agence de Romilly-sur-Seine, <?= e($site['agence']['adresse']) ?>. Mes annonces sont publiées par le réseau, avec leurs photos, leurs visites virtuelles et leurs diagnostics.</p>
      <p class="spaced"><a class="link-arrow" href="<?= e($site['liens']['joyaProfil']) ?>" rel="noopener" target="_blank">Mon profil sur joya.immo<?= icon('arrow-out') ?></a></p>
      <h3>Me suivre</h3>
      <div class="socials">
        <?php foreach ($site['reseaux'] as $r): ?>
        <a href="<?= e($r['url']) ?>" rel="noopener me" target="_blank"><?= e($r['nom']) ?><span class="visually-hidden"> (nouvel onglet)</span><?= icon('arrow-out') ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="section section--final" aria-labelledby="t-fin">
  <div class="wrap final">
    <h2 class="final__title reveal" id="t-fin">Faisons connaissance.</h2>
    <p class="lead reveal">Tout commence par une conversation, et souvent par l'estimation offerte de votre bien.</p>
    <div class="final__actions reveal">
      <a class="btn btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
      <a class="btn btn--ghost btn--large" href="/contact"><span>Me contacter</span></a>
    </div>
  </div>
</section>
