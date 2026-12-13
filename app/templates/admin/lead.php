<?php
$rows = include APP . '/templates/emails/_fields.php';
$d = $lead['data'];
?>
<p><a href="/admin/demandes">← Toutes les demandes</a></p>
<h1><?= e(trim($d['prenom'] . ' ' . $d['nom'])) ?></h1>
<p class="a-muted">Demande <?= e($lead['id']) ?> · <?= e(date('d/m/Y à H:i', strtotime($lead['createdAt']))) ?> · <?= $lead['traitee'] ? 'traitée' : 'à traiter' ?></p>
<div class="a-actions">
  <a class="a-btn" href="mailto:<?= e($d['email']) ?>">Répondre par e-mail</a>
  <?php if (!empty($d['telephone'])): ?><a class="a-btn a-btn--ghost" href="<?= e(tel_href($d['telephone'])) ?>">Appeler <?= e($d['telephone']) ?></a><?php endif; ?>
</div>
<dl class="a-dl">
  <?php foreach ($rows as [$label, $value]): ?><div><dt><?= e($label) ?></dt><dd><?= nl2br(e($value)) ?></dd></div><?php endforeach; ?>
  <div><dt>Prospection par e-mail</dt><dd><?= ($d['consentEmail'] ?? false) ? 'Accord donné' : 'Non' ?></dd></div>
  <div><dt>Prospection par téléphone</dt><dd><?= ($d['consentTel'] ?? false) ? 'Accord donné (valable 1 an)' : 'Non — rappel uniquement pour cette demande' ?></dd></div>
  <div><dt>E-mail à Claire</dt><dd><?= e($lead['mail']['claire'] ?? '') === 'sent' ? 'Envoyé' : 'Non envoyé' . (!empty($lead['mail']['error']) ? ' (' . e($lead['mail']['error']) . ')' : '') ?></dd></div>
</dl>
<div class="a-actions">
  <form method="post" action="/admin/demandes/<?= e($lead['id']) ?>"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="traitee"><button class="a-btn a-btn--ghost" type="submit"><?= $lead['traitee'] ? 'Remettre à traiter' : 'Marquer comme traitée' ?></button></form>
  <?php if (($lead['mail']['claire'] ?? '') !== 'sent'): ?>
  <form method="post" action="/admin/demandes/<?= e($lead['id']) ?>"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="renvoyer"><button class="a-btn a-btn--ghost" type="submit">Renvoyer l'e-mail</button></form>
  <?php endif; ?>
  <form method="post" action="/admin/demandes/<?= e($lead['id']) ?>" data-confirm><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="supprimer"><button class="a-btn a-btn--danger" type="submit">Supprimer définitivement</button></form>
</div>
<p class="a-muted">Supprimer répond à une demande d'effacement (RGPD). La copie reçue par e-mail est à supprimer aussi dans votre messagerie.</p>
