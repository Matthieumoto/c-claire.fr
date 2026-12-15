<?php
$a = $site['agence'];
$legal = $site['legal'];
?>
<footer class="site-footer">
  <div class="site-footer__top wrap">
    <div class="site-footer__brand">
      <a class="site-footer__joya" href="<?= e($a['url']) ?>" rel="noopener" target="_blank"><img src="<?= e(asset('img/joya/logo-joya-blanc.png')) ?>" width="640" height="250" alt="Joya, groupe immobilier" loading="lazy"><span class="visually-hidden">(nouvel onglet)</span></a>
      <p class="site-footer__name">Claire KREMER</p>
      <p class="site-footer__role"><?= e($site['identite']['statut']) ?>, réseau <?= e($site['identite']['reseau']) ?>.<br>Romilly-sur-Seine et alentours, depuis <?= (int) $site['identite']['depuis'] ?>.</p>
    </div>
    <nav class="site-footer__col" aria-label="Pages du site">
      <h2 class="site-footer__title">Le site</h2>
      <ul>
        <li><a href="/biens">Biens à vendre</a></li>
        <li><a href="/estimation">Estimation</a></li>
        <li><a href="/claire">Claire</a></li>
        <li><a href="/secteur">Secteur</a></li>
        <li><a href="/immobilier/romilly-sur-seine">Immobilier à Romilly-sur-Seine</a></li>
        <?php if (App\Blog::published() !== []): ?><li><a href="/blog">Blog</a></li><?php endif; ?>
        <li><a href="/contact">Contact</a></li>
      </ul>
    </nav>
    <div class="site-footer__col">
      <h2 class="site-footer__title">Contact</h2>
      <ul>
        <li><?= contact_link('tel', 'clair') ?></li>
        <li><?= contact_link('mail', 'clair') ?></li>
        <li><a href="<?= e($site['contact']['rdvUrl']) ?>" rel="noopener" target="_blank">Prendre rendez-vous<span class="visually-hidden"> (nouvel onglet)</span> ↗</a></li>
      </ul>
      <address class="site-footer__address">
        <?= e($a['nom']) ?><br><?= e($a['adresse']) ?><br><?= e($a['codePostal'] . ' ' . $a['ville']) ?>
      </address>
    </div>
    <div class="site-footer__col">
      <h2 class="site-footer__title">Suivre Claire</h2>
      <ul>
        <?php foreach ($site['reseaux'] as $r): ?>
        <li><a href="<?= e($r['url']) ?>" rel="noopener me" target="_blank"><?= e($r['nom']) ?><span class="visually-hidden"> (nouvel onglet)</span> ↗</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="site-footer__bottom wrap">
    <ul class="site-footer__legal">
      <li><a href="/mentions-legales">Mentions légales</a></li>
      <li><a href="/confidentialite">Confidentialité</a></li>
      <li><a href="/cookies">Cookies</a></li>
      <li><a href="<?= e($site['liens']['honoraires']) ?>" rel="noopener" target="_blank">Barème des honoraires (PDF)<span class="visually-hidden"> (nouvel onglet)</span></a></li>
    </ul>
    <p class="site-footer__card">Carte professionnelle <?= e($legal['carteNumero']) ?></p>
    <p class="site-footer__credits">© <?= date('Y') ?> Claire KREMER · Relief : IGN · Ventes : DVF (DGFiP)</p>
  </div>
</footer>
