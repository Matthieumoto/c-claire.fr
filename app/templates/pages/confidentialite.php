<?php
$l = $legal;
?>
<header class="page-hero wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li aria-current="page">Confidentialité</li></ol></nav>
  <h1 class="page-hero__title">Vos données, en clair.</h1>
  <p class="lead page-hero__lead">Ce site collecte le strict nécessaire pour répondre à vos demandes. Voici ce qui est collecté, pourquoi, combien de temps, et comment exercer vos droits.</p>
</header>
<div class="wrap legal-page">
  <div class="prose">
    <h2>Responsable du traitement</h2>
    <p>Claire KREMER, agent immobilier — <?= a_fournir($l['adressePro'], 'adresse professionnelle') ?> — <?= contact_link('mail', 'encre') ?>.</p>

    <h2>Ce que le site collecte</h2>
    <ul>
      <li><strong>Quand vous remplissez un formulaire</strong> : prénom, nom, e-mail, téléphone (facultatif), votre projet, les informations que vous donnez sur le bien (type, commune, surface, état…) ou sur votre recherche, votre message, et vos choix de consentement.</li>
      <li><strong>Pour bloquer les envois abusifs</strong> : une empreinte chiffrée et non réversible de votre adresse IP, avec l'heure d'envoi. Elle est supprimée sous 48 heures.</li>
      <li><strong>Journaux techniques de l'hébergeur</strong> (adresse IP, page demandée, date) : <?= a_fournir('', 'durée de conservation des journaux chez l\'hébergeur') ?>.</li>
    </ul>
    <p>Aucun outil de mesure d'audience, de publicité ou de réseau social n'est installé sur le site.</p>

    <h2>Pourquoi, sur quelle base, combien de temps</h2>
    <div class="table-scroll">
      <table class="legal-table">
        <thead><tr><th scope="col">Finalité</th><th scope="col">Base légale</th><th scope="col">Durée de conservation</th></tr></thead>
        <tbody>
          <tr><td>Répondre à votre demande (estimation, visite, recherche, question) et vous envoyer un accusé de réception</td><td>Mesures précontractuelles prises à votre demande (art. 6.1.b RGPD)</td><td>3 ans après notre dernier échange. Une copie technique est conservée 6 mois sur le serveur du site, puis supprimée automatiquement.</td></tr>
          <tr><td>Vous envoyer par e-mail des biens ou des informations liés à votre projet, <em>uniquement si vous avez coché la case correspondante</em></td><td>Consentement (art. 6.1.a RGPD)</td><td>Jusqu'au retrait de votre accord, et au plus 3 ans après notre dernier échange</td></tr>
          <tr><td>Vous appeler pour des propositions commerciales au-delà de votre demande, <em>uniquement si vous avez coché la case correspondante</em></td><td>Consentement (art. L.223-1 du Code de la consommation)</td><td>Accord valable 1 an. La preuve de votre accord est conservée 3 ans.</td></tr>
          <tr><td>Prévenir les envois abusifs</td><td>Intérêt légitime : sécurité du site (art. 6.1.f RGPD)</td><td>48 heures</td></tr>
        </tbody>
      </table>
    </div>
    <p>Envoyer une demande n'inscrit à aucune liste : les deux cases de prospection sont facultatives, décochées par défaut et indépendantes de votre demande. Votre numéro sert uniquement à vous rappeler au sujet de celle-ci, sauf si vous avez coché la case dédiée.</p>

    <h2>Qui y a accès</h2>
    <p>Claire KREMER uniquement. Si votre demande aboutit à un mandat, les informations nécessaires sont partagées avec l'agence <?= e($site['agence']['nom']) ?> qui gère le dossier <?= a_fournir('', 'à confirmer par Claire') ?>. Vos données ne sont jamais vendues ni cédées.</p>
    <p>Prestataires techniques (sous-traitants)&nbsp;:</p>
    <ul>
      <li>Hébergement du site : <?= a_fournir($l['hebergeurNom'], 'hébergeur') ?> (France).</li>
      <li>Messagerie électronique : <?= a_fournir($l['messagerie'], 'service d\'envoi et de réception des e-mails (ex. Google Workspace : Google Ireland Ltd, transferts éventuels vers les États-Unis encadrés par le Data Privacy Framework)') ?>.</li>
    </ul>

    <h2>Contenus de tiers</h2>
    <p>Les vidéos (YouTube) et les visites virtuelles (Giraffe360) des biens ne se chargent que si vous cliquez pour les lancer. Ces services appliquent alors leur propre politique de confidentialité et peuvent déposer des cookies. La maquette 3D d'un bien s'ouvre dans un nouvel onglet, sur un site hébergé par GitHub : elle ne dépose pas de cookie et garde votre aménagement dans votre navigateur seulement. Le lien « Prendre rendez-vous » ouvre Google Agenda dans un nouvel onglet : les informations que vous y saisissez sont traitées par Google.</p>

    <h2>Vos droits</h2>
    <p>Vous pouvez demander l'accès à vos données, leur rectification, leur effacement, la limitation de leur traitement, leur portabilité, vous opposer à leur traitement et retirer à tout moment votre consentement, sans conséquence sur la réponse à votre demande. Vous pouvez aussi définir des directives sur le sort de vos données après votre décès.</p>
    <p>Écrivez à <?= contact_link('mail', 'encre') ?>. Une réponse vous sera apportée dans un délai d'un mois. Si vous estimez que vos droits ne sont pas respectés, vous pouvez adresser une réclamation à la CNIL (<a href="https://www.cnil.fr/fr/plaintes" rel="noopener" target="_blank">cnil.fr</a>).</p>

    <h2>Sécurité</h2>
    <p>Le site est servi en HTTPS. Les formulaires sont protégés contre les envois automatisés, et les identifiants techniques (messagerie, administration) sont stockés sur le serveur, jamais dans votre navigateur.</p>

    <p><small>Dernière mise à jour : <?= e(date_fr(filemtime(__FILE__))) ?>.</small></p>
  </div>
</div>
