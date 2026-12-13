<?php
/** Page locale d'une commune publiée (contenu éditable dans l'admin + données réelles). */
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li><a href="/secteur">Secteur</a></li><li aria-current="page"><?= e($c['nom']) ?></li></ol></nav>
  <p class="eyebrow"><?= e($c['codePostal']) ?> · <?= e($c['departement']) ?></p>
  <div class="page-hero__grid">
    <h1 class="page-hero__title">Immobilier à <?= e($c['nom']) ?></h1>
    <div>
      <?php if (!empty($c['intro'])): ?><p class="lead"><?= e($c['intro']) ?></p><?php endif; ?>
      <div class="actions-row spaced">
        <a class="btn" href="/estimation"><span>Faire estimer mon bien à <?= e($c['nom']) ?></span><?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</header>

<?php if ($latest): ?>
<section class="section section--compact" aria-labelledby="t-chiffres">
  <div class="wrap">
    <h2 class="visually-hidden" id="t-chiffres">Chiffres clés</h2>
    <dl class="facts-band">
      <div><dt>Maisons, prix médian</dt><dd><?= nombre($latest['medianePrixM2']) ?> €/m²<small><?= (int) $latest['annee'] ?> · <?= $latest['ventes'] ?> ventes</small></dd></div>
      <div><dt>La moitié des maisons</dt><dd><?= nombre($latest['q1PrixM2']) ?> – <?= nombre($latest['q3PrixM2']) ?><small>€/m² (1er au 3e quartile)</small></dd></div>
      <?php if ($latestAppt): ?><div><dt>Appartements</dt><dd><?= nombre($latestAppt['medianePrixM2']) ?> €/m²<small><?= (int) $latestAppt['annee'] ?> · <?= $latestAppt['ventes'] ?> ventes</small></dd></div><?php endif; ?>
      <div><dt>Population</dt><dd><?= nombre($c['population']) ?><small>habitants (INSEE)</small></dd></div>
    </dl>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($c['texte'])): ?>
<section class="section" aria-labelledby="t-regard">
  <div class="wrap two-col">
    <div><p class="eyebrow">Le regard de Claire</p><h2 class="h2" id="t-regard">Vivre à <?= e($c['nom']) ?>.</h2></div>
    <div class="prose">
      <?= clean_html($c['texte']) ?>
      <?php $v = $site['video'] ?? []; if ($c['role'] === 'centre' && !empty($v['presentation'])): ?>
      <div class="spaced"><?= App\View::partial('partials/video', ['url' => $v['presentation'], 'title' => $v['presentationTitre'] ?? 'Claire KREMER', 'duration' => $v['presentationDuree'] ?? null, 'transcript' => $v['transcription'] ?? null, 'poster' => 'video/presentation', 'id' => 'video-claire']) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($biens): ?>
<section class="section" aria-labelledby="t-biens">
  <div class="wrap">
    <header class="section-head section-head--split">
      <div><p class="eyebrow">En vente</p><h2 class="h2" id="t-biens"><?= count($biens) ?> <?= pluriel(count($biens), 'bien') ?> à <?= e($c['nom']) ?>.</h2></div>
      <div class="section-head__aside"><a class="link-arrow" href="/biens?commune=<?= e($c['slug']) ?>">Les voir avec les filtres<?= icon('arrow') ?></a></div>
    </header>
    <div class="listing__grid">
      <?php foreach (array_slice($biens, 0, 6) as $p): ?><?= App\View::partial('partials/property-card', ['p' => $p, 'h' => 'h3', 'sizes' => '(min-width: 1520px) 680px, (min-width: 720px) calc(50vw - 80px), calc(100vw - 40px)']) ?><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($market && $latest): ?>
<section class="section section--stone" aria-labelledby="t-marche">
  <div class="wrap market">
    <div>
      <p class="eyebrow">Ventes réelles</p>
      <h2 class="h2" id="t-marche">Le marché depuis <?= (int) array_key_first($market['annees']) ?>.</h2>
      <div class="spaced"><?= App\View::partial('partials/market-table', ['market' => $market, 'nom' => $c['nom']]) ?></div>
    </div>
    <?php if (!empty($market['histogramme'])): ?>
    <div><?= App\View::partial('partials/histogram', ['hist' => $market['histogramme'], 'stats' => $latest, 'theme' => 'light', 'label' => $c['nom']]) ?></div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="section section--final" aria-labelledby="t-fin">
  <div class="wrap final">
    <h2 class="final__title" id="t-fin">Vendre à <?= e($c['nom']) ?>&nbsp;?</h2>
    <p class="lead">Une estimation offerte, sur place, appuyée sur les ventes réelles de la commune.</p>
    <div class="final__actions">
      <a class="btn btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
      <a class="btn btn--ghost btn--large" href="/contact"><span>Contacter Claire</span></a>
    </div>
  </div>
</section>
