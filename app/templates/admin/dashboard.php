<?php
use App\Leads\LeadValidator as V;

$sources = ['none' => 'Aucune (renvoi vers joya.immo)', 'json_feed' => 'Flux officiel Joya / Netty', 'netty_public' => 'Pages publiques joya.immo (accord écrit requis)'];
$pending = count(array_filter($leads, fn ($l) => !$l['traitee']));
?>
<h1>Bonjour Claire.</h1>

<div class="a-grid">
  <section class="a-card">
    <h2>Dernières demandes</h2>
    <?php if (!$leads): ?>
      <p class="a-muted">Aucune demande pour l'instant. Elles arrivent aussi par e-mail.</p>
    <?php else: ?>
      <ul class="a-list">
        <?php foreach ($leads as $l): $d = $l['data']; ?>
        <li><a href="/admin/demandes/<?= e($l['id']) ?>"><strong><?= e(trim($d['prenom'] . ' ' . $d['nom'])) ?></strong> · <?= e(V::PROJETS[$d['projet']] ?? '') ?><?= !empty($d['commune']) ? ' · ' . e($d['commune']) : '' ?></a>
          <span class="a-muted"><?= e(date('d/m H:i', strtotime($l['createdAt']))) ?><?= $l['traitee'] ? ' · traitée' : '' ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p><a href="/admin/demandes">Toutes les demandes →</a></p>
    <?php endif; ?>
  </section>

  <section class="a-card">
    <h2>Biens</h2>
    <p><strong><?= $count ?></strong> bien<?= $count > 1 ? 's' : '' ?> affiché<?= $count > 1 ? 's' : '' ?> sur le site.</p>
    <p class="a-muted">Source : <?= e($sources[$source] ?? $source) ?></p>
    <?php if (!empty($state['lastSuccessAt'])): ?><p class="a-muted">Dernière mise à jour réussie : <?= e(date('d/m/Y à H:i', (int) $state['lastSuccessAt'])) ?></p><?php endif; ?>
    <?php if (($state['status'] ?? '') === 'error'): ?><p class="a-error">Dernier essai en erreur : <?= e($state['error'] ?? '') ?></p><?php endif; ?>
    <?php if ($source !== 'none'): ?>
    <form method="post" action="/admin/synchro"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="a-btn a-btn--ghost" type="submit">Mettre à jour maintenant</button></form>
    <?php endif; ?>
    <p class="a-muted">Les biens se mettent à jour automatiquement toutes les heures : rien à saisir.</p>
  </section>

  <section class="a-card">
    <h2>À compléter</h2>
    <?php if ($missing): ?>
      <p>Mentions légales encore manquantes sur le site&nbsp;:</p>
      <ul class="a-bullets"><?php foreach ($missing as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
      <p><a href="/admin/contenu/legal">Compléter les mentions légales →</a></p>
    <?php else: ?>
      <p>Les mentions légales sont complètes.</p>
    <?php endif; ?>
    <?php if (!$testimonials): ?><p class="a-muted">Aucun témoignage : la section reste masquée. <a href="/admin/contenu/temoignages">En ajouter</a></p><?php endif; ?>
  </section>

  <section class="a-card">
    <h2>Textes du site</h2>
    <ul class="a-list">
      <?php foreach (App\Admin\Schema::sections() as $k => $s): ?><li><a href="/admin/contenu/<?= e($k) ?>"><?= e($s['titre']) ?></a></li><?php endforeach; ?>
      <li><a href="/admin/photos">Photos</a></li>
    </ul>
  </section>
</div>
