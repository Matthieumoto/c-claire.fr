<?php
$est = $site['estimation'];
$years = $market['annees'] ?? [];
ksort($years);
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Estimation</li></ol></nav>
  <p class="eyebrow">Estimation offerte et sans engagement</p>
  <div class="page-hero__grid">
    <h1 class="page-hero__title"><?= e($est['titre']) ?></h1>
    <div>
      <p class="lead"><?= e($est['intro']) ?></p>
      <div class="actions-row spaced">
        <a class="btn btn--large" href="#questionnaire"><span>Commencer · 2 minutes</span><?= icon('arrow') ?></a>
        <a class="link-arrow" href="<?= e(tel_href($site['contact']['telephone'])) ?>">ou appeler le <?= e($site['contact']['telephone']) ?></a>
      </div>
    </div>
  </div>
</header>

<section class="section section--compact" aria-labelledby="t-etapes">
  <div class="wrap">
    <h2 class="visually-hidden" id="t-etapes">Comment se déroule une estimation</h2>
    <ol class="est-steps">
      <?php foreach ($est['etapes'] as $i => $s): ?>
      <li class="reveal">
        <span class="est-steps__n" aria-hidden="true"><?= $i + 1 ?></span>
        <h3><?= e($s['titre']) ?></h3>
        <p><?= e($s['texte']) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section section--ink" aria-labelledby="t-criteres">
  <div class="wrap">
    <header class="section-head section-head--split">
      <div>
        <p class="eyebrow eyebrow--light reveal">Ce que regarde une estimation</p>
        <h2 class="h2 reveal" id="t-criteres">Un prix se construit pièce par pièce.</h2>
      </div>
      <p class="lead section-head__aside reveal">Le prix au mètre carré d'une commune n'est qu'un point de départ. Voici ce qui fait monter ou baisser la valeur d'un bien précis.</p>
    </header>
    <ul class="criteria">
      <?php foreach ($est['criteres'] as $c): ?>
      <li class="reveal"><h3><?= e($c['titre']) ?></h3><p><?= e($c['texte']) ?></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php if ($latest && !empty($market['histogramme'])): ?>
<section class="section" aria-labelledby="t-marche">
  <div class="wrap market">
    <div>
      <p class="eyebrow reveal">Ventes réelles</p>
      <h2 class="h2 reveal" id="t-marche">Romilly-sur-Seine, en chiffres vérifiables.</h2>
      <p class="lead reveal spaced">En <?= (int) $latest['annee'] ?>, <?= nombre($latest['ventes']) ?> maisons ont été vendues à Romilly-sur-Seine. La moitié d'entre elles entre <?= nombre($latest['q1PrixM2']) ?> et <?= nombre($latest['q3PrixM2']) ?> € le m². Plus de <?= nombre(floor(($latest['q3PrixM2'] - $latest['q1PrixM2']) / 100) * 100) ?> € d'écart par mètre carré entre deux maisons de la même ville : c'est pour cela qu'une estimation se fait sur place.</p>
      <div class="table-scroll spaced reveal">
        <table class="market-table">
          <caption>Prix médian au m², Romilly-sur-Seine</caption>
          <thead><tr><th scope="col">Année</th><th scope="col">Maisons</th><th scope="col">Ventes</th><th scope="col">Appartements</th><th scope="col">Ventes</th></tr></thead>
          <tbody>
            <?php foreach ($years as $y => $row): ?>
            <tr>
              <th scope="row"><?= (int) $y ?></th>
              <td><?= isset($row['maisons']) ? nombre($row['maisons']['medianePrixM2']) . ' €' : '—' ?></td>
              <td><?= isset($row['maisons']) ? $row['maisons']['ventes'] : '—' ?></td>
              <td><?= isset($row['appartements']) ? nombre($row['appartements']['medianePrixM2']) . ' €' : '—' ?></td>
              <td><?= isset($row['appartements']) ? $row['appartements']['ventes'] : '—' ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="market-note">Source : <?= e(App\Market::source()) ?> <?= e($market['methode'] ?? App\Market::data()['methode'] ?? '') ?> Les ventes d'appartements sont peu nombreuses : leurs médianes varient fortement d'une année à l'autre.</p>
    </div>
    <div class="reveal">
      <?= App\View::partial('partials/histogram', ['hist' => $market['histogramme'], 'stats' => $latest, 'theme' => 'light', 'label' => 'Romilly-sur-Seine']) ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section--stone form-section" id="questionnaire" aria-labelledby="t-form">
  <div class="wrap form-layout">
    <div class="form-layout__intro">
      <p class="eyebrow">Questionnaire</p>
      <h2 class="h2" id="t-form">Parlez-moi de votre bien.</h2>
      <p class="lead">Six questions courtes. Je reviens vers vous personnellement pour convenir d'une visite.</p>
      <ul class="reassure">
        <li><?= icon('check') ?><span>Offert et sans engagement</span></li>
        <li><?= icon('check') ?><span>Vos données ne servent qu'à cette demande</span></li>
        <li><?= icon('check') ?><span>Pas de démarchage sans votre accord</span></li>
      </ul>
    </div>
    <div>
      <?= App\View::partial('partials/wizard', ['token' => $token, 'origin' => '/estimation', 'preset' => 'estimer', 'form' => $form, 'idp' => 'est']) ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="t-faq">
  <div class="wrap">
    <header class="section-head">
      <p class="eyebrow">Questions fréquentes</p>
      <h2 class="h2" id="t-faq">Avant de demander une estimation.</h2>
    </header>
    <div class="faq">
      <?php foreach ($est['faq'] as $f): ?>
      <details><summary><?= e($f['q']) ?></summary><p><?= e($f['r']) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
