<?php
$communes = array_values(array_filter($sector, fn ($c) => $c['role'] !== 'repere'));
usort($communes, fn ($a, $b) => [$b['role'] === 'centre', $a['distanceKm']] <=> [$a['role'] === 'centre', $b['distanceKm']]);
$reperes = array_values(array_filter($sector, fn ($c) => $c['role'] === 'repere'));
$romilly = null;
foreach ($sector as $c) {
    if ($c['role'] === 'centre') { $romilly = $c; }
}
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Secteur</li></ol></nav>
  <div class="page-hero__grid">
    <h1 class="page-hero__title">Romilly-sur-Seine et alentours</h1>
    <p class="lead">Le secteur où je travaille : la vallée de la Seine autour de Romilly, entre Aube, Marne et Seine-et-Marne.</p>
  </div>
</header>

<section class="section section--ink section--map" aria-labelledby="t-carte">
  <div class="wrap">
    <h2 class="visually-hidden" id="t-carte">Carte du secteur</h2>
    <div class="sector sector--page">
      <div class="sector__map">
        <?= App\View::partial('partials/territory', ['sector' => $sector, 'theme' => 'dark']) ?>
      </div>
      <div class="prose sector__geo">
        <p>Romilly-sur-Seine s'étend sur la rive gauche de la Seine, dans le nord-ouest de l'Aube. À 4,6 km au nord, à Marcilly-sur-Seine, l'Aube rejoint la Seine. Sur la carte, le relief va de 55 m au fond de la vallée à 260 m sur les plateaux.</p>
        <p>Les biens que je présente se situent à Romilly et dans les communes voisines, côté Aube comme côté Marne, et parfois un peu plus loin, jusqu'à Villiers-sur-Seine ou Saint-Parres-aux-Tertres.</p>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="t-communes">
  <div class="wrap">
    <header class="section-head section-head--split">
      <div>
        <p class="eyebrow">Les communes</p>
        <h2 class="h2" id="t-communes">Où se trouvent les biens.</h2>
      </div>
      <p class="lead section-head__aside">Population : chiffres de l'INSEE. Distances à vol d'oiseau depuis le centre de Romilly-sur-Seine.</p>
    </header>
    <div class="communes" data-commune-list>
      <?php foreach ($communes as $c): ?>
      <div class="communes__row" data-commune="<?= e($c['slug']) ?>">
        <h3 class="communes__name"><?php if (!empty($c['publie'])): ?><a href="/immobilier/<?= e($c['slug']) ?>"><?= e($c['nom']) ?></a><?php else: ?><?= e($c['nom']) ?><?php endif; ?></h3>
        <p class="communes__meta"><?= e($c['codePostal']) ?> · <?= e($c['departement']) ?> · <?= nombre($c['population']) ?> habitants<?= $c['role'] !== 'centre' ? ' · ' . nombre($c['distanceKm'], 1) . ' km' : '' ?></p>
        <p class="communes__biens">
          <?php if ($c['biens']): ?><a class="link-arrow" href="/biens?commune=<?= e($c['slug']) ?>"><?= $c['biens'] ?> <?= pluriel($c['biens'], 'bien') ?> en vente<?= icon('arrow') ?></a><?php else: ?><span class="communes__none">Aucun bien en vente actuellement</span><?php endif; ?>
        </p>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($reperes): ?>
    <p class="market-note">Repères sur la carte : <?php echo e(implode(', ', array_map(fn ($r) => $r['nom'] . ' (' . nombre($r['distanceKm'], 1) . ' km)', $reperes))); ?>. Paris est à environ 107 km à vol d'oiseau.</p>
    <?php endif; ?>
  </div>
</section>

<?php if ($latest && $market): ?>
<section class="section section--stone" aria-labelledby="t-marche">
  <div class="wrap market">
    <div>
      <p class="eyebrow">Le marché à Romilly-sur-Seine</p>
      <h2 class="h2" id="t-marche">Ce que disent les ventes réelles.</h2>
      <dl class="facts-band spaced">
        <div><dt>Maisons, prix médian</dt><dd><?= nombre($latest['medianePrixM2']) ?> €/m²<small><?= (int) $latest['annee'] ?> · <?= $latest['ventes'] ?> ventes</small></dd></div>
        <div><dt>Prix médian d'une maison</dt><dd><?= euros($latest['medianePrix']) ?><small>surface médiane <?= $latest['medianeSurface'] ?> m²</small></dd></div>
        <?php if ($latestAppt): ?>
        <div><dt>Appartements</dt><dd><?= nombre($latestAppt['medianePrixM2']) ?> €/m²<small><?= (int) $latestAppt['annee'] ?> · <?= $latestAppt['ventes'] ?> ventes</small></dd></div>
        <?php endif; ?>
        <?php if ($romilly): ?><div><dt>Population</dt><dd><?= nombre($romilly['population']) ?><small>habitants (INSEE)</small></dd></div><?php endif; ?>
      </dl>
    </div>
    <div>
      <?= App\View::partial('partials/market-table', ['market' => $market, 'nom' => 'Romilly-sur-Seine']) ?>
      <p class="spaced"><a class="link-arrow" href="/immobilier/romilly-sur-seine">L'immobilier à Romilly-sur-Seine<?= icon('arrow') ?></a></p>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section--final" aria-labelledby="t-fin">
  <div class="wrap final">
    <h2 class="final__title" id="t-fin">Votre bien est dans le secteur&nbsp;?</h2>
    <p class="lead">Je l'estime gratuitement, sur place, en le comparant aux ventes réelles autour de chez vous.</p>
    <div class="final__actions"><a class="btn btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a></div>
  </div>
</section>
