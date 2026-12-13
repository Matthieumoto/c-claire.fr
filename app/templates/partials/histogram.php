<?php
/**
 * Distribution des prix au m² (DVF). Une seule série : la moitié centrale des ventes
 * (1er au 3e quartile) est mise en évidence, le reste en gris (couleurs validées).
 * @var array $hist   {annee, de, a, pas, effectifs[]}
 * @var array $stats  {medianePrixM2, q1PrixM2, q3PrixM2, ventes}
 * @var string $theme  dark|light
 * @var string $label  ex. « Romilly-sur-Seine »
 */
$theme ??= 'light';
$from = (int) $hist['de'];
$to = (int) $hist['a'];
$step = (int) $hist['pas'];
$counts = $hist['effectifs'];
$max = max($counts) ?: 1;
$grid = (int) (ceil($max / 5) * 5);
$pct = fn (float $v) => round(max(0, min(100, ($v - $from) / ($to - $from) * 100)), 2);
$q1 = (int) $stats['q1PrixM2'];
$q3 = (int) $stats['q3PrixM2'];
$med = (int) $stats['medianePrixM2'];
$total = array_sum($counts);
?>
<figure class="hist hist--<?= e($theme) ?>" data-chart>
  <figcaption class="hist__caption">
    <span class="hist__title">Prix au m² des maisons vendues à <?= e($label) ?> en <?= (int) $hist['annee'] ?></span>
    <span class="hist__sub"><?= nombre($total) ?> ventes, par tranches de <?= $step ?> €/m² · source DVF (DGFiP)</span>
  </figcaption>
  <div class="hist__plot">
    <div class="hist__iqr" style="left:<?= $pct($q1) ?>%;width:<?= $pct($q3) - $pct($q1) ?>%">
      <span>La moitié des ventes : <?= nombre($q1) ?> – <?= nombre($q3) ?> €/m²</span>
    </div>
    <div class="hist__bars" style="--n:<?= count($counts) ?>">
      <span class="hist__gridline" style="bottom:<?= round($grid / max($grid, $max) * 100, 2) ?>%"><span><?= $grid ?> ventes</span></span>
      <?php foreach ($counts as $i => $n):
          $lo = $from + $i * $step;
          $in = ($lo + $step / 2) >= $q1 && ($lo + $step / 2) <= $q3;
          $tip = nombre($lo) . ' – ' . nombre($lo + $step) . ' €/m² : ' . $n . ' ' . pluriel($n, 'vente');
      ?>
      <span class="hist__slot" data-tip="<?= e($tip) ?>"><span class="hist__bar<?= $in ? ' is-in' : '' ?>" style="height:<?= round($n / max($grid, $max) * 100, 2) ?>%"></span></span>
      <?php endforeach; ?>
      <span class="hist__median" style="left:<?= $pct($med) ?>%"><span>Médiane <?= nombre($med) ?> €/m²</span></span>
    </div>
    <div class="hist__axis" aria-hidden="true">
      <?php for ($t = (int) (ceil($from / 500) * 500); $t <= $to; $t += 500): ?>
        <span style="left:<?= $pct($t) ?>%"><?= nombre($t) ?></span>
      <?php endfor; ?>
      <span class="hist__unit">€/m²</span>
    </div>
    <div class="hist__tip" role="status" aria-live="polite" hidden></div>
  </div>
  <details class="hist__table">
    <summary>Voir les données</summary>
    <table>
      <caption class="visually-hidden">Nombre de ventes de maisons par tranche de prix au m², <?= e($label) ?>, <?= (int) $hist['annee'] ?></caption>
      <thead><tr><th scope="col">Prix au m²</th><th scope="col">Ventes</th></tr></thead>
      <tbody>
      <?php foreach ($counts as $i => $n): if (!$n) { continue; } $lo = $from + $i * $step; ?>
        <tr><td><?= ($i === 0 ? 'moins de ' . nombre($lo + $step) : nombre($lo) . ' – ' . nombre($lo + $step)) ?> €</td><td><?= $n ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </details>
</figure>
