<?php
use App\Leads\LeadValidator as V;

/**
 * Questionnaire en étapes (amélioration progressive).
 * @var string $token
 * @var string $origin       chemin de la page (/estimation, /contact, /biens/…)
 * @var ?string $preset      projet présélectionné (estimer, acheter…)
 * @var ?string $bienRef
 * @var array $form          ['values' => [], 'errors' => [], 'message' => '']
 * @var string $idp          préfixe d'identifiants (plusieurs formulaires possibles)
 */
$form ??= [];
$val = $form['values'] ?? [];
$err = $form['errors'] ?? [];
$preset ??= null;
$bienRef ??= $val['bienRef'] ?? null;
$idp ??= 'q';
if ($preset && empty($val['projet'])) {
    $val['projet'] = $preset;
}
$v = fn (string $k) => e($val[$k] ?? '');
$checked = fn (string $k, string $value) => (($val[$k] ?? '') === $value) ? ' checked' : '';
$invalid = fn (string $k) => isset($err[$k]) ? ' aria-invalid="true" aria-describedby="' . $idp . '-' . $k . '-err"' : '';
$error = fn (string $k) => isset($err[$k]) ? '<p class="field__error" id="' . $idp . '-' . $k . '-err">' . e($err[$k]) . '</p>' : '';
$hint = fn (string $k, string $text) => '<p class="field__hint" id="' . $idp . '-' . $k . '-hint">' . $text . '</p>';
?>
<form class="wizard" method="post" action="/contact" data-wizard data-origin="<?= e($origin) ?>"<?= $preset ? ' data-preset="' . e($preset) . '"' : '' ?>>
  <input type="hidden" name="_jeton" value="<?= e($token) ?>">
  <input type="hidden" name="origine" value="<?= e($origin) ?>">
  <?php if ($bienRef): ?><input type="hidden" name="bienRef" value="<?= e($bienRef) ?>"><?php endif; ?>
  <div class="hp" aria-hidden="true">
    <label for="<?= $idp ?>-site">Ne pas remplir ce champ</label>
    <input id="<?= $idp ?>-site" type="text" name="site_web" tabindex="-1" autocomplete="off">
  </div>

  <?php if (!empty($form['message'])): ?>
  <div class="wizard__alert" role="alert" tabindex="-1" data-server-errors>
    <p><strong><?= e($form['message']) ?></strong></p>
    <?php if ($err): ?><ul><?php foreach ($err as $k => $m): ?><li><a href="#<?= $idp . '-' . e($k) ?>"><?= e($m) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="wizard__head" aria-hidden="true" data-wizard-head hidden>
    <p class="wizard__count"><span data-step-index>1</span> / <span data-step-total>6</span></p>
    <div class="wizard__progress"><span class="wizard__bar" data-progress></span></div>
  </div>
  <p class="visually-hidden" aria-live="polite" data-step-status></p>

  <!-- 1. Projet -->
  <fieldset class="step" data-step="projet" data-label="Votre projet">
    <legend class="step__title" tabindex="-1">Quel est votre projet&nbsp;?</legend>
    <div class="choices choices--projet"<?= $invalid('projet') ?>>
      <?php foreach (['vendre' => 'Mettre mon bien en vente', 'estimer' => 'Connaître la valeur de mon bien', 'acheter' => 'Trouver un bien dans le secteur', 'autre' => 'Une question, un conseil'] as $k => $sub): ?>
      <label class="choice">
        <input type="radio" name="projet" value="<?= $k ?>" required<?= $checked('projet', $k) ?><?= $k === 'vendre' ? ' id="' . $idp . '-projet"' : '' ?>>
        <span class="choice__label"><?= e(V::PROJETS[$k]) ?></span>
        <span class="choice__hint"><?= e($sub) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <?= $error('projet') ?>
  </fieldset>

  <!-- 2. Type de bien -->
  <fieldset class="step" data-step="type" data-when="vendre estimer acheter" data-label="Type de bien">
    <legend class="step__title" tabindex="-1" data-legend-acheter="Quel type de bien recherchez-vous&nbsp;?">Quel type de bien&nbsp;?</legend>
    <div class="choices choices--type"<?= $invalid('typeBien') ?>>
      <?php foreach (V::TYPES as $k => $label): ?>
      <label class="choice choice--compact">
        <input type="radio" name="typeBien" value="<?= $k ?>" data-required-when="vendre estimer acheter"<?= $checked('typeBien', $k) ?><?= $k === 'maison' ? ' id="' . $idp . '-typeBien"' : '' ?>>
        <span class="choice__label"><?= e($label) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <?= $error('typeBien') ?>
  </fieldset>

  <!-- 3a. Localisation (vendeur) -->
  <fieldset class="step" data-step="lieu" data-when="vendre estimer" data-label="Localisation">
    <legend class="step__title" tabindex="-1">Où se trouve le bien&nbsp;?</legend>
    <div class="fields">
      <div class="field field--wide">
        <label for="<?= $idp ?>-commune">Commune</label>
        <input id="<?= $idp ?>-commune" name="commune" type="text" autocomplete="address-level2" value="<?= $v('commune') ?>" maxlength="80" data-required-when="vendre estimer" data-commune-input list="<?= $idp ?>-communes" placeholder="Romilly-sur-Seine"<?= $invalid('commune') ?>>
        <datalist id="<?= $idp ?>-communes" data-communes-list></datalist>
        <?= $error('commune') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-codePostal">Code postal <span class="field__opt">facultatif</span></label>
        <input id="<?= $idp ?>-codePostal" name="codePostal" type="text" inputmode="numeric" autocomplete="postal-code" pattern="\d{5}" maxlength="5" value="<?= $v('codePostal') ?>" data-postal-input<?= $invalid('codePostal') ?>>
        <?= $error('codePostal') ?>
      </div>
      <div class="field field--full">
        <label for="<?= $idp ?>-adresse">Adresse <span class="field__opt">facultatif</span></label>
        <input id="<?= $idp ?>-adresse" name="adresse" type="text" autocomplete="street-address" maxlength="160" value="<?= $v('adresse') ?>" aria-describedby="<?= $idp ?>-adresse-hint">
        <?= $hint('adresse', 'Utile pour préparer l’estimation. Vous pouvez aussi la donner plus tard.') ?>
      </div>
    </div>
  </fieldset>

  <!-- 3b. Recherche (acheteur) -->
  <fieldset class="step" data-step="recherche" data-when="acheter" data-label="Votre recherche">
    <legend class="step__title" tabindex="-1">Que recherchez-vous&nbsp;?</legend>
    <div class="fields">
      <div class="field field--full">
        <label for="<?= $idp ?>-communes-recherche">Communes ou secteur</label>
        <input id="<?= $idp ?>-communes-recherche" name="communes" type="text" maxlength="200" value="<?= $v('communes') ?>" data-required-when="acheter" placeholder="Romilly-sur-Seine et alentours" aria-describedby="<?= $idp ?>-communes-hint"<?= $invalid('communes') ?>>
        <?= $hint('communes', 'Une ou plusieurs communes, ou simplement « autour de Romilly ».') ?>
        <?= $error('communes') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-budget">Budget maximum <span class="field__opt">facultatif</span></label>
        <div class="field__unit"><input id="<?= $idp ?>-budget" name="budget" type="text" inputmode="numeric" value="<?= $v('budget') ?>" maxlength="12"<?= $invalid('budget') ?>><span aria-hidden="true">€</span></div>
        <?= $error('budget') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-surfaceMin">Surface minimale <span class="field__opt">facultatif</span></label>
        <div class="field__unit"><input id="<?= $idp ?>-surfaceMin" name="surfaceMin" type="text" inputmode="numeric" value="<?= $v('surfaceMin') ?>" maxlength="6"<?= $invalid('surfaceMin') ?>><span aria-hidden="true">m²</span></div>
        <?= $error('surfaceMin') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-chambresMin">Chambres minimum <span class="field__opt">facultatif</span></label>
        <input id="<?= $idp ?>-chambresMin" name="chambresMin" type="number" min="0" max="30" inputmode="numeric" value="<?= $v('chambresMin') ?>"<?= $invalid('chambresMin') ?>>
        <?= $error('chambresMin') ?>
      </div>
    </div>
  </fieldset>

  <!-- 4. Le bien (vendeur) -->
  <fieldset class="step" data-step="bien" data-when="vendre estimer" data-label="Le bien">
    <legend class="step__title" tabindex="-1">Parlez-moi du bien</legend>
    <p class="step__intro">Des valeurs approximatives suffisent. Tout est facultatif.</p>
    <div class="fields fields--4">
      <div class="field">
        <label for="<?= $idp ?>-surface">Surface habitable</label>
        <div class="field__unit"><input id="<?= $idp ?>-surface" name="surface" type="text" inputmode="decimal" maxlength="6" value="<?= $v('surface') ?>"<?= $invalid('surface') ?>><span aria-hidden="true">m²</span></div>
        <?= $error('surface') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-pieces">Pièces</label>
        <input id="<?= $idp ?>-pieces" name="pieces" type="number" min="1" max="50" inputmode="numeric" value="<?= $v('pieces') ?>"<?= $invalid('pieces') ?>>
        <?= $error('pieces') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-chambres">Chambres</label>
        <input id="<?= $idp ?>-chambres" name="chambres" type="number" min="0" max="30" inputmode="numeric" value="<?= $v('chambres') ?>"<?= $invalid('chambres') ?>>
        <?= $error('chambres') ?>
      </div>
      <div class="field" data-show-types="maison terrain immeuble autre">
        <label for="<?= $idp ?>-terrain">Terrain</label>
        <div class="field__unit"><input id="<?= $idp ?>-terrain" name="terrain" type="text" inputmode="numeric" maxlength="8" value="<?= $v('terrain') ?>"<?= $invalid('terrain') ?>><span aria-hidden="true">m²</span></div>
        <?= $error('terrain') ?>
      </div>
    </div>
    <fieldset class="subfield">
      <legend>État général</legend>
      <div class="pills">
        <?php foreach (V::ETATS as $k => $label): ?>
        <label class="pill"><input type="radio" name="etat" value="<?= $k ?>"<?= $checked('etat', $k) ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
  </fieldset>

  <!-- 5. Échéance -->
  <fieldset class="step" data-step="delai" data-when="vendre estimer acheter" data-label="Échéance">
    <legend class="step__title" tabindex="-1">Quand souhaitez-vous avancer&nbsp;?</legend>
    <div class="choices choices--delai"<?= $invalid('echeance') ?>>
      <?php foreach (V::ECHEANCES as $k => $label): ?>
      <label class="choice choice--compact">
        <input type="radio" name="echeance" value="<?= $k ?>" data-required-when="vendre estimer acheter"<?= $checked('echeance', $k) ?><?= $k === 'immediat' ? ' id="' . $idp . '-echeance"' : '' ?>>
        <span class="choice__label"><?= e($label) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <?= $error('echeance') ?>
  </fieldset>

  <!-- 6. Coordonnées -->
  <fieldset class="step" data-step="coordonnees" data-label="Vos coordonnées">
    <legend class="step__title" tabindex="-1">Comment vous joindre&nbsp;?</legend>
    <div class="fields">
      <div class="field">
        <label for="<?= $idp ?>-prenom">Prénom</label>
        <input id="<?= $idp ?>-prenom" name="prenom" type="text" autocomplete="given-name" maxlength="60" required value="<?= $v('prenom') ?>"<?= $invalid('prenom') ?>>
        <?= $error('prenom') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-nom">Nom</label>
        <input id="<?= $idp ?>-nom" name="nom" type="text" autocomplete="family-name" maxlength="60" required value="<?= $v('nom') ?>"<?= $invalid('nom') ?>>
        <?= $error('nom') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-email">E-mail</label>
        <input id="<?= $idp ?>-email" name="email" type="email" autocomplete="email" maxlength="160" required value="<?= $v('email') ?>" spellcheck="false"<?= $invalid('email') ?>>
        <?= $error('email') ?>
      </div>
      <div class="field">
        <label for="<?= $idp ?>-telephone">Téléphone <span class="field__opt">facultatif</span></label>
        <input id="<?= $idp ?>-telephone" name="telephone" type="tel" autocomplete="tel" maxlength="20" value="<?= $v('telephone') ?>" aria-describedby="<?= $idp ?>-telephone-hint"<?= $invalid('telephone') ?>>
        <?= $hint('telephone', 'Seulement si vous préférez être rappelé au sujet de cette demande.') ?>
        <?= $error('telephone') ?>
      </div>
    </div>
    <fieldset class="subfield">
      <legend>Vous préférez une réponse</legend>
      <div class="pills">
        <?php foreach (V::CONTACTS as $k => $label): ?>
        <label class="pill"><input type="radio" name="contactPrefere" value="<?= $k ?>"<?= ($val['contactPrefere'] ?? 'email') === $k ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="field field--full">
      <label for="<?= $idp ?>-message">Message <span class="field__opt" data-message-opt>facultatif</span></label>
      <textarea id="<?= $idp ?>-message" name="message" rows="4" maxlength="3000" data-required-when="autre"<?= $invalid('message') ?>><?= $v('message') ?></textarea>
      <?= $error('message') ?>
    </div>

    <div class="privacy">
      <p class="privacy__text">Vos informations sont utilisées uniquement par Claire KREMER pour répondre à cette demande. Elles ne sont ni vendues, ni cédées. <a href="/confidentialite">Ce que deviennent vos données</a></p>
      <p class="privacy__opt">Facultatif, et indépendant de votre demande&nbsp;:</p>
      <label class="check">
        <input type="checkbox" name="consentEmail" value="1"<?= !empty($val['consentEmail']) ? ' checked' : '' ?>>
        <span><?= e(V::CONSENT_EMAIL) ?></span>
      </label>
      <label class="check">
        <input type="checkbox" name="consentTel" value="1"<?= !empty($val['consentTel']) ? ' checked' : '' ?>>
        <span><?= e(V::CONSENT_TEL) ?></span>
      </label>
    </div>
  </fieldset>

  <div class="wizard__nav">
    <button type="button" class="btn btn--ghost wizard__prev" data-prev hidden><?= icon('chevron-left') ?><span>Retour</span></button>
    <button type="button" class="btn wizard__next" data-next hidden><span>Continuer</span><?= icon('arrow') ?></button>
    <button type="submit" class="btn wizard__submit" data-submit><span>Envoyer ma demande</span><?= icon('arrow') ?></button>
  </div>
  <p class="wizard__error" role="alert" data-wizard-error hidden></p>
</form>
<div class="wizard-done" data-wizard-done hidden tabindex="-1">
  <p class="wizard-done__mark" aria-hidden="true"><?= icon('check') ?></p>
  <h3 class="wizard-done__title">Demande envoyée.</h3>
  <p class="wizard-done__text">Merci. Claire a bien reçu votre demande et revient vers vous personnellement. Un e-mail de confirmation vient de vous être envoyé.</p>
  <p class="wizard-done__id">Numéro de demande : <strong data-done-id></strong></p>
</div>
