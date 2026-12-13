<?php
$l = $legal;
$a = $site['agence'];
$row = fn (string $label, string $html) => '<div><dt>' . e($label) . '</dt><dd>' . $html . '</dd></div>';
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Mentions légales</li></ol></nav>
  <h1 class="page-hero__title">Mentions légales</h1>
</header>
<div class="wrap legal-page">
  <div class="prose">
    <h2>Éditeur du site</h2>
    <dl class="legal-dl">
      <?= $row('Nom', a_fournir($l['editeur'], 'nom de l\'éditeur')) ?>
      <?= $row('Statut', a_fournir($l['statutJuridique'], 'forme juridique (entreprise individuelle, société, agent commercial…)')) ?>
      <?= $row('SIREN / SIRET', a_fournir($l['siren'], 'numéro SIREN ou SIRET')) ?>
      <?= $row('Immatriculation', a_fournir($l['immatriculation'], 'RCS, RSAC ou registre national des entreprises, avec la ville')) ?>
      <?= $row('Adresse professionnelle', a_fournir($l['adressePro'], 'adresse professionnelle')) ?>
      <?= $row('Téléphone', e($site['contact']['telephone'])) ?>
      <?= $row('E-mail', '<a href="mailto:' . e($site['contact']['email']) . '">' . e($site['contact']['email']) . '</a>') ?>
      <?= $row('N° de TVA intracommunautaire', a_fournir($l['tva'], 'numéro de TVA, ou mention « TVA non applicable, art. 293 B du CGI »')) ?>
      <?= $row('Directeur de la publication', a_fournir($l['directeurPublication'], 'directeur de la publication')) ?>
    </dl>

    <h2>Activité réglementée</h2>
    <p>Activité de transaction immobilière exercée dans le cadre de la loi n° 70-9 du 2 janvier 1970 (loi Hoguet) et de son décret d'application n° 72-678 du 20 juillet 1972.</p>
    <dl class="legal-dl">
      <?= $row('Carte professionnelle', e($l['carteActivite']) . ' n° ' . a_fournir($l['carteNumero'], 'numéro de carte')) ?>
      <?= $row('Délivrée par', a_fournir($l['carteCci'], 'CCI ayant délivré la carte')) ?>
      <?= $row('Garantie financière', a_fournir($l['garantieFinanciere'], 'organisme garant et montant, ou mention de non-détention de fonds')) ?>
      <?= $row('Assurance responsabilité civile professionnelle', a_fournir(trim($l['rcpAssureur'] . ($l['rcpContrat'] ? ', contrat n° ' . $l['rcpContrat'] : '')), 'assureur, numéro de contrat et couverture géographique')) ?>
      <?= $row('Réseau', 'Joya — agence ' . e($a['nom']) . ', ' . e($a['adresse']) . ', ' . e($a['codePostal'] . ' ' . $a['ville'])) ?>
      <?= $row('Barème des honoraires', '<a href="' . e($site['liens']['honoraires']) . '" rel="noopener" target="_blank">Consulter le barème (PDF)</a>') ?>
    </dl>
    <p>Les honoraires et les informations réglementaires propres à chaque bien (diagnostic de performance énergétique, copropriété, risques) figurent sur la fiche du bien.</p>

    <h2>Médiation de la consommation</h2>
    <p>Conformément aux articles L.611-1 et suivants du Code de la consommation, en cas de litige non résolu après une réclamation écrite, vous pouvez recourir gratuitement au médiateur de la consommation suivant : <?= a_fournir($l['mediateur'], 'nom, adresse et site du médiateur') ?>.</p>

    <h2>Hébergement</h2>
    <p><?= a_fournir($l['hebergeurNom'], 'raison sociale de l\'hébergeur') ?><br><?= a_fournir($l['hebergeurAdresse'], 'adresse de l\'hébergeur') ?><br><?= a_fournir($l['hebergeurTelephone'], 'téléphone de l\'hébergeur') ?></p>

    <h2>Contenus et crédits</h2>
    <ul>
      <li>Textes et photographies du site, hors annonces : Claire KREMER, sauf mention contraire. Toute reproduction nécessite son accord.</li>
      <li>Annonces immobilières (textes, photographies, étiquettes énergie) : réseau Joya.</li>
      <li>Relief et cours d'eau : IGN, RGE ALTI et BD TOPO, Licence Ouverte 2.0.</li>
      <li>Ventes immobilières : Demandes de valeurs foncières (DVF), DGFiP, Licence Ouverte 2.0. Seules des statistiques agrégées sont publiées.</li>
      <li>Populations et codes postaux : INSEE, via geo.api.gouv.fr.</li>
      <li>Polices de caractères : Newsreader (Production Type) et Schibsted Grotesk, licence SIL Open Font License.</li>
    </ul>

    <h2>Données personnelles et cookies</h2>
    <p>Voir la <a href="/confidentialite">politique de confidentialité</a> et la page <a href="/cookies">cookies</a>.</p>
  </div>
</div>
