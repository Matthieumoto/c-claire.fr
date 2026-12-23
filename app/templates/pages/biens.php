<?php
$count = count($list);
$active = array_filter(array_intersect_key($q, array_flip(['type', 'commune', 'budget', 'surface', 'chambres'])));
$budgets = [50000, 80000, 100000, 150000, 200000, 250000, 300000, 400000];
$surfaces = [50, 80, 100, 120, 150, 200];
$sel = fn ($k, $v) => (string) ($q[$k] ?? '') === (string) $v ? ' selected' : '';
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Biens à vendre</li></ol></nav>
  <div class="page-hero__grid">
    <h1 class="page-hero__title">Biens à vendre</h1>
    <p class="lead page-hero__lead">
      <?php if ($total): ?>
        <?= $total ?> <?= pluriel($total, 'bien') ?> à vendre à Romilly-sur-Seine et dans les communes voisines : maisons, appartements et locaux.
      <?php else: ?>
        Les biens que je présente à Romilly-sur-Seine et dans les communes voisines.
      <?php endif; ?>
    </p>
  </div>
</header>

<?php if ($total): ?>
<form class="filters" method="get" action="/biens" data-filters aria-label="Filtrer les biens">
  <div class="filters__inner wrap">
    <button class="filters__toggle" type="button" aria-expanded="false" aria-controls="filtres-panneau" data-filters-toggle>
      <span>Filtrer<?= $active ? ' (' . count($active) . ')' : '' ?></span><?= icon('filter') ?>
    </button>
    <div class="filters__panel" id="filtres-panneau">
      <div class="filters__group">
        <label for="f-type">Type</label>
        <select class="select" id="f-type" name="type">
          <option value="">Tous</option>
          <?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>"<?= $sel('type', $k) ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="filters__group">
        <label for="f-commune">Commune</label>
        <select class="select" id="f-commune" name="commune">
          <option value="">Toutes</option>
          <?php foreach ($cities as $slug => $name): ?><option value="<?= e($slug) ?>"<?= $sel('commune', $slug) ?>><?= e($name) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="filters__group">
        <label for="f-budget">Budget max.</label>
        <select class="select" id="f-budget" name="budget">
          <option value="">Indifférent</option>
          <?php foreach ($budgets as $b): ?><option value="<?= $b ?>"<?= $sel('budget', $b) ?>><?= euros($b) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="filters__group">
        <label for="f-surface">Surface min.</label>
        <select class="select" id="f-surface" name="surface">
          <option value="">Indifférente</option>
          <?php foreach ($surfaces as $s): ?><option value="<?= $s ?>"<?= $sel('surface', $s) ?>><?= $s ?> m²</option><?php endforeach; ?>
        </select>
      </div>
      <fieldset class="filters__group">
        <legend class="filters__legend">Chambres</legend>
        <div class="seg">
          <?php foreach (['' => 'Toutes', '1' => '1+', '2' => '2+', '3' => '3+', '4' => '4+'] as $v => $l): ?>
          <label><input type="radio" name="chambres" value="<?= $v ?>"<?= (string) ($q['chambres'] ?? '') === (string) $v ? ' checked' : '' ?>><span><?= $l ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="filters__group">
        <label for="f-tri">Trier</label>
        <select class="select" id="f-tri" name="tri">
          <option value="recent"<?= $sel('tri', 'recent') ?>>Plus récents</option>
          <option value="prix-asc"<?= $sel('tri', 'prix-asc') ?>>Prix croissant</option>
          <option value="prix-desc"<?= $sel('tri', 'prix-desc') ?>>Prix décroissant</option>
          <option value="surface"<?= $sel('tri', 'surface') ?>>Plus grande surface</option>
        </select>
      </div>
      <div class="filters__end">
        <p class="filters__count" aria-live="polite" data-filters-count><strong><?= $count ?></strong> <?= pluriel($count, 'bien') ?></p>
        <a class="filters__reset" href="/biens" data-filters-reset<?= $active ? '' : ' hidden' ?>>Réinitialiser</a>
        <button class="btn btn--small filters__submit" type="submit">Afficher</button>
      </div>
    </div>
  </div>
</form>

<section class="listing wrap" aria-label="Résultats">
  <div class="listing__grid" data-listing>
    <?php $visible = 0; foreach ($ordered as $i => $p): $isFiltered = !isset($matched[$p->ref()]); $offset = !$isFiltered && $visible++ % 2 === 1; ?>
      <?= App\View::partial('partials/property-card', ['p' => $p, 'h' => 'h2', 'sizes' => '(min-width: 1520px) 680px, (min-width: 720px) calc(50vw - 80px), calc(100vw - 40px)', 'eager' => $i < 2, 'priority' => $i === 0, 'filtered' => $isFiltered, 'offset' => $offset]) ?>
    <?php endforeach; ?>
  </div>
  <div class="listing__empty" data-listing-empty<?= $count ? ' hidden' : '' ?>>
    <h2 class="h3">Aucun bien ne correspond à ces critères pour l'instant.</h2>
    <p>De nouveaux biens arrivent régulièrement, et certains se vendent avant même d'être publiés. Décrivez ce que vous cherchez : Claire vous prévient dès qu'un bien correspond.</p>
    <div class="actions-row">
      <a class="btn" href="/contact?projet=acheter#questionnaire" data-search-handoff><span>Confier ma recherche à Claire</span><?= icon('arrow') ?></a>
      <a class="link-arrow" href="/biens" data-filters-reset>Voir tous les biens<?= icon('arrow') ?></a>
    </div>
  </div>
  <p class="listing__joya"><a class="btn btn--joya" href="<?= e($site['liens']['joyaAnnonces']) ?>" rel="noopener" target="_blank"><span>Toutes mes annonces sur joya.immo</span><?= icon('arrow-out') ?><span class="visually-hidden"> (nouvel onglet)</span></a></p>
  <p class="listing__source">Annonces publiées par Claire KREMER au sein du réseau Joya, mises à jour automatiquement. Prix honoraires d'agence inclus ; le détail des honoraires et les informations réglementaires figurent sur chaque fiche. <a href="<?= e($site['liens']['honoraires']) ?>" rel="noopener" target="_blank">Barème des honoraires (PDF)</a>.</p>
</section>
<?php else: ?>
<section class="listing wrap">
  <div class="listing__empty">
    <h2 class="h3">Mes annonces sont publiées sur le site du réseau Joya.</h2>
    <p>Photos, visites virtuelles, diagnostics et prix y sont à jour. Vous cherchez quelque chose de précis ? Décrivez votre recherche, je vous préviens dès qu'un bien correspond.</p>
    <div class="actions-row">
      <a class="btn" href="<?= e($site['liens']['joyaAnnonces']) ?>" rel="noopener" target="_blank"><span>Voir mes annonces sur joya.immo</span><?= icon('arrow-out') ?></a>
      <a class="link-arrow" href="/contact?projet=acheter#questionnaire">Confier ma recherche<?= icon('arrow') ?></a>
    </div>
  </div>
</section>
<?php endif; ?>
