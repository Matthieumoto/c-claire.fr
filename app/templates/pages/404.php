<section class="page-hero wrap">
  <p class="notfound__code">Erreur 404</p>
  <?php if ($wasProperty): ?>
  <h1 class="page-hero__title">Ce bien n'est plus en ligne.</h1>
  <p class="lead page-hero__lead">Il a probablement été vendu. D'autres sont peut-être faits pour vous, et Claire peut aussi vous prévenir dès qu'un bien correspond à votre recherche.</p>
  <div class="actions-row spaced">
    <a class="btn" href="/biens"><span>Voir les biens à vendre</span><?= icon('arrow') ?></a>
    <a class="link-arrow" href="/contact?projet=acheter#questionnaire">Confier ma recherche<?= icon('arrow') ?></a>
  </div>
  <?php else: ?>
  <h1 class="page-hero__title">Cette page n'existe pas.</h1>
  <p class="lead page-hero__lead">L'adresse est peut-être mal saisie, ou la page a été déplacée.</p>
  <div class="actions-row spaced">
    <a class="btn" href="/"><span>Retour à l'accueil</span><?= icon('arrow') ?></a>
    <a class="link-arrow" href="/biens">Biens à vendre<?= icon('arrow') ?></a>
    <a class="link-arrow" href="/estimation">Estimation<?= icon('arrow') ?></a>
  </div>
  <?php endif; ?>
</section>
<?php if ($featured): ?>
<section class="related wrap" aria-labelledby="t-404-biens">
  <h2 class="h3" id="t-404-biens">Actuellement en vente</h2>
  <div class="related__grid spaced">
    <?php foreach ($featured as $p): ?><?= App\View::partial('partials/property-card', ['p' => $p, 'h' => 'h3', 'sizes' => '(min-width: 1520px) 460px, (min-width: 720px) 30vw, calc(100vw - 40px)']) ?><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
