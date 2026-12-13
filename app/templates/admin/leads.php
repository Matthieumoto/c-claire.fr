<?php
use App\Leads\LeadValidator as V;
?>
<h1>Demandes</h1>
<p class="a-intro">Chaque demande est aussi envoyée par e-mail. Les copies sont supprimées automatiquement du serveur après 6 mois.</p>
<?php if (!$leads): ?>
<p class="a-muted">Aucune demande pour l'instant.</p>
<?php else: ?>
<div class="a-table-wrap">
<table class="a-table">
  <thead><tr><th scope="col">Date</th><th scope="col">Personne</th><th scope="col">Projet</th><th scope="col">Bien / commune</th><th scope="col">E-mail envoyé</th><th scope="col">Statut</th></tr></thead>
  <tbody>
  <?php foreach ($leads as $l): $d = $l['data']; ?>
    <tr<?= $l['traitee'] ? ' class="is-done"' : '' ?>>
      <td><?= e(date('d/m/Y H:i', strtotime($l['createdAt']))) ?></td>
      <td><a href="/admin/demandes/<?= e($l['id']) ?>"><?= e(trim($d['prenom'] . ' ' . $d['nom'])) ?></a></td>
      <td><?= e(V::PROJETS[$d['projet']] ?? '') ?></td>
      <td><?= e(!empty($d['bienRef']) ? 'Réf. ' . $d['bienRef'] : ($d['commune'] ?? $d['communes'] ?? '—')) ?></td>
      <td><?= ($l['mail']['claire'] ?? '') === 'sent' ? 'oui' : '<strong class="a-error">non</strong>' ?></td>
      <td><?= $l['traitee'] ? 'Traitée' : 'À traiter' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
