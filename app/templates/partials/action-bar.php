<nav class="action-bar" aria-label="Contacter Claire" data-action-bar>
  <a class="action-bar__item" href="/contact" data-contact="<?= base64_encode(tel_href($site['contact']['telephone'])) ?>"><?= icon('phone') ?><span>Appeler</span></a>
  <a class="action-bar__item" href="/contact#questionnaire"><?= icon('mail') ?><span>Écrire</span></a>
  <a class="action-bar__item action-bar__item--main" href="/estimation#questionnaire"><span>Estimer mon bien</span><?= icon('arrow') ?></a>
</nav>
