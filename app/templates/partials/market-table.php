<?php
/** Tableau des médianes DVF d'une commune. @var array $market @var string $nom */
$years = $market['annees'] ?? [];
ksort($years);
?>
<div class="table-scroll">
  <table class="market-table">
    <caption>Prix médian au m² des ventes, <?= e($nom) ?></caption>
    <thead><tr><th scope="col">Année</th><th scope="col">Maisons</th><th scope="col">Ventes</th><th scope="col">Prix médian</th><th scope="col">Appartements</th><th scope="col">Ventes</th></tr></thead>
    <tbody>
      <?php foreach ($years as $y => $row): $m = $row['maisons'] ?? null; $a = $row['appartements'] ?? null; ?>
      <tr>
        <th scope="row"><?= (int) $y ?></th>
        <td><?= $m ? nombre($m['medianePrixM2']) . ' €/m²' : '—' ?></td>
        <td><?= $m ? $m['ventes'] : '—' ?></td>
        <td><?= $m ? euros($m['medianePrix']) : '—' ?></td>
        <td><?= $a ? nombre($a['medianePrixM2']) . ' €/m²' : '—' ?></td>
        <td><?= $a ? $a['ventes'] : '—' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="market-note">Source : DVF, Demandes de valeurs foncières (DGFiP), données ouvertes. <?= e(App\Market::data()['methode'] ?? '') ?> Les données publiques sont diffusées avec plusieurs mois de décalage.</p>
