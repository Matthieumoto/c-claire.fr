<?php
use App\Leads\LeadValidator as V;

/** Formulaire court d'une fiche : visite ou question, coordonnées, consentements séparés. */
$idp = 'b';
?>
<form class="wizard wizard--single" method="post" action="/contact" data-wizard data-single data-origin="<?= e($p->url()) ?>">
  <input type="hidden" name="_jeton" value="<?= e($token) ?>">
  <input type="hidden" name="origine" value="<?= e(substr($p->url(), 0, 120)) ?>">
  <input type="hidden" name="bienRef" value="<?= e($p->ref()) ?>">
  <div class="hp" aria-hidden="true"><label for="b-site">Ne pas remplir ce champ</label><input id="b-site" type="text" name="site_web" tabindex="-1" autocomplete="off"></div>
  <fieldset class="step" data-step="coordonnees">
    <legend class="visually-hidden">Contacter Claire au sujet de <?= e($p->displayName()) ?> (réf. <?= e($p->ref()) ?>)</legend>
    <div class="choices choices--type" role="radiogroup" aria-label="Votre demande">
      <label class="choice choice--compact"><input type="radio" name="projet" value="visite" id="b-projet" checked required><span class="choice__label">Organiser une visite</span></label>
      <label class="choice choice--compact"><input type="radio" name="projet" value="question" required><span class="choice__label">Poser une question</span></label>
    </div>
    <div class="fields">
      <div class="field"><label for="b-prenom">Prénom</label><input id="b-prenom" name="prenom" type="text" autocomplete="given-name" maxlength="60" required></div>
      <div class="field"><label for="b-nom">Nom</label><input id="b-nom" name="nom" type="text" autocomplete="family-name" maxlength="60" required></div>
      <div class="field"><label for="b-email">E-mail</label><input id="b-email" name="email" type="email" autocomplete="email" maxlength="160" required spellcheck="false"></div>
      <div class="field">
        <label for="b-telephone">Téléphone <span class="field__opt">facultatif</span></label>
        <input id="b-telephone" name="telephone" type="tel" autocomplete="tel" maxlength="20" aria-describedby="b-telephone-hint">
        <p class="field__hint" id="b-telephone-hint">Pour convenir plus vite d’un créneau de visite.</p>
      </div>
    </div>
    <input type="hidden" name="contactPrefere" value="email" data-contact-auto>
    <div class="field field--full">
      <label for="b-message">Message <span class="field__opt" data-message-opt>facultatif</span></label>
      <textarea id="b-message" name="message" rows="4" maxlength="3000" data-required-when="question" placeholder="Vos disponibilités, vos questions sur ce bien…"></textarea>
    </div>
    <div class="privacy">
      <p class="privacy__text">Vos informations sont utilisées uniquement par Claire KREMER pour répondre à cette demande. <a href="/confidentialite">Ce que deviennent vos données</a></p>
      <p class="privacy__opt">Facultatif, et indépendant de votre demande&nbsp;:</p>
      <label class="check"><input type="checkbox" name="consentEmail" value="1"><span><?= e(V::CONSENT_EMAIL) ?></span></label>
      <label class="check"><input type="checkbox" name="consentTel" value="1"><span><?= e(V::CONSENT_TEL) ?></span></label>
    </div>
  </fieldset>
  <div class="wizard__nav">
    <button type="submit" class="btn wizard__submit" data-submit><span>Envoyer à Claire</span><?= icon('arrow') ?></button>
  </div>
  <p class="wizard__error" role="alert" data-wizard-error hidden></p>
</form>
<div class="wizard-done" data-wizard-done hidden tabindex="-1">
  <p class="wizard-done__mark" aria-hidden="true"><?= icon('check') ?></p>
  <h3 class="wizard-done__title">Message envoyé.</h3>
  <p class="wizard-done__text">Claire a bien reçu votre demande au sujet de ce bien (réf. <?= e($p->ref()) ?>) et revient vers vous personnellement. Un e-mail de confirmation vient de vous être envoyé.</p>
  <p class="wizard-done__id">Numéro de demande : <strong data-done-id></strong></p>
</div>
