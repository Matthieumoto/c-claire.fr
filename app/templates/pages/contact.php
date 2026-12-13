<?php
$a = $site['agence'];
$preset = $form['values']['projet'] ?? null;
?>
<header class="page-hero wrap contact-hero">
  <div>
    <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Contact</li></ol></nav>
    <h1 class="page-hero__title">Parlons de votre projet.</h1>
    <p class="lead page-hero__lead">Appelez, écrivez ou choisissez un créneau. Vous pouvez aussi remplir le questionnaire ci-dessous : il me permet de préparer notre premier échange.</p>
  </div>
  <div class="contact-hero__media reveal-img">
    <?= picture('claire/claire-cles', '(min-width: 960px) 34vw, 100vw', 'Claire KREMER au téléphone, un trousseau de clés à la main, à Romilly-sur-Seine', ['width' => 2048, 'height' => 2560, 'loading' => 'eager']) ?>
  </div>
</header>

<section class="wrap" aria-label="Moyens de contact">
  <div class="channels">
    <a class="channel" href="<?= e(tel_href($site['contact']['telephone'])) ?>">
      <span class="channel__label"><?= icon('phone') ?>Téléphone</span>
      <span class="channel__value"><?= e($site['contact']['telephone']) ?></span>
      <span class="channel__note">Ligne directe de Claire.</span>
    </a>
    <a class="channel" href="mailto:<?= e($site['contact']['email']) ?>">
      <span class="channel__label"><?= icon('mail') ?>E-mail</span>
      <span class="channel__value"><?= e($site['contact']['email']) ?></span>
      <span class="channel__note">Pour une question précise ou l'envoi de documents.</span>
    </a>
    <a class="channel" href="<?= e($site['contact']['rdvUrl']) ?>" rel="noopener" target="_blank">
      <span class="channel__label"><?= icon('calendar') ?>Rendez-vous</span>
      <span class="channel__value">Choisir un créneau ↗</span>
      <span class="channel__note">Agenda en ligne (Google Agenda), s'ouvre dans un nouvel onglet.</span>
    </a>
  </div>
</section>

<section class="section form-section" id="questionnaire" aria-labelledby="t-form">
  <div class="wrap form-layout">
    <div class="form-layout__intro">
      <p class="eyebrow">Questionnaire</p>
      <h2 class="h2" id="t-form">Votre demande, étape par étape.</h2>
      <p class="lead">Vendre, faire estimer, acheter ou simplement poser une question : quelques étapes courtes, et je reviens vers vous.</p>
      <ul class="reassure">
        <li><?= icon('check') ?><span>Réponse personnelle de Claire</span></li>
        <li><?= icon('check') ?><span>Téléphone facultatif</span></li>
        <li><?= icon('check') ?><span>Aucune inscription à une liste de diffusion sans votre accord</span></li>
      </ul>
    </div>
    <div>
      <?= App\View::partial('partials/wizard', ['token' => $token, 'origin' => '/contact', 'preset' => $preset, 'form' => $form, 'idp' => 'ct']) ?>
    </div>
  </div>
</section>

<section class="section section--stone" aria-labelledby="t-agence">
  <div class="wrap agency">
    <div>
      <p class="eyebrow">L'agence</p>
      <h2 class="h2" id="t-agence"><?= e($a['nom']) ?></h2>
      <div class="agency__photo spaced"><?= picture('lieux/agence-joya', '(min-width: 960px) 36vw, 100vw', 'Façade de l’agence Joya, place des Martyrs pour la Libération à Romilly-sur-Seine', ['width' => 1800, 'height' => 1067]) ?></div>
    </div>
    <div class="prose">
      <address><?= e($a['adresse']) ?><br><?= e($a['codePostal'] . ' ' . $a['ville']) ?></address>
      <p>Agence : <a href="<?= e(tel_href($a['telephone'])) ?>"><?= e($a['telephone']) ?></a><br>Horaires de l'agence : <?= e($a['horaires']) ?>.</p>
      <p>Pour être sûr de me trouver, prenez rendez-vous ou appelez-moi directement.</p>
      <p class="actions-row">
        <a class="link-arrow" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e(rawurlencode($a['adresse'] . ', ' . $a['codePostal'] . ' ' . $a['ville'])) ?>" rel="noopener" target="_blank">Itinéraire (Google Maps)<span class="visually-hidden"> (nouvel onglet)</span><?= icon('arrow-out') ?></a>
      </p>
    </div>
  </div>
</section>
