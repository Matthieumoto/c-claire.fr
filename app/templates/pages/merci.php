<section class="page-hero wrap notfound">
  <p class="eyebrow">Demande envoyée</p>
  <h1 class="page-hero__title">Merci.</h1>
  <p class="lead page-hero__lead">Votre demande est bien arrivée. Claire la lit personnellement et revient vers vous. Un e-mail de confirmation vient de vous être envoyé.</p>
  <?php if ($id): ?><p class="spaced">Numéro de demande : <strong><?= e($id) ?></strong></p><?php endif; ?>
  <div class="actions-row spaced">
    <a class="btn" href="/biens"><span>Voir les biens à vendre</span><?= icon('arrow') ?></a>
    <a class="link-arrow" href="/">Retour à l'accueil<?= icon('arrow') ?></a>
  </div>
</section>
