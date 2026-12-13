<?php
/**
 * Carte du territoire. Rendu de base : courbes de niveau SVG (identique partout, sans JS).
 * Amélioration : relief WebGL (territory.js) sur ordinateur, si le mouvement est autorisé.
 * @var array $sector  communes (content/sector.json + nombre de biens)
 * @var string $theme  dark|light
 * @var ?string $highlight  nom d'une commune à mettre en avant (fiche d'un bien)
 * @var bool $webgl
 */
$theme ??= 'dark';
$highlight ??= null;
$webgl ??= true;
$geo = json_read(PUBLIC_DIR . '/assets/data/territoire.json', []);
$pos = [];
foreach ($geo['communes'] ?? [] as $c) {
    $pos[$c['nom']] = $c;
}
?>
<figure class="territory territory--<?= e($theme) ?>"<?= $webgl ? ' data-territory data-src="' . e(asset('data/territoire.json')) . '" data-relief="' . e(asset('data/relief.bin')) . '"' : '' ?> style="--ratio:<?= e((string) ($geo['aspect'] ?? 1.377)) ?>">
  <div class="territory__stage">
    <img class="territory__svg" src="<?= asset('img/territoire-' . ($theme === 'dark' ? 'sombre' : 'clair') . '.svg') ?>" alt="" loading="lazy" decoding="async" width="1377" height="1000">
    <ul class="territory__labels">
      <?php foreach ($sector as $c):
          $g = $pos[$c['nom']] ?? null;
          if (!$g) { continue; }
          $cls = 'tlabel tlabel--' . $c['role'] . ' tlabel--' . $c['etiquette'];
          if ($highlight && $c['nom'] === $highlight) { $cls .= ' is-highlight'; }
          if ($highlight && $c['nom'] !== $highlight && $c['role'] === 'secteur') { $cls .= ' is-muted'; }
      ?>
      <li class="<?= $cls ?>" data-commune="<?= e($c['slug']) ?>" data-u="<?= $g['u'] ?>" data-v="<?= $g['v'] ?>" data-z="<?= $g['z'] ?>" style="--u:<?= $g['u'] ?>;--v:<?= $g['v'] ?>">
        <span class="tlabel__dot" aria-hidden="true"></span>
        <span class="tlabel__name"><?= e($c['nom']) ?><?php if (!empty($c['biens']) && !$highlight): ?> <span class="tlabel__count"><?= (int) $c['biens'] ?></span><?php endif; ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <span class="territory__river territory__river--seine" style="--u:.075;--v:.535" aria-hidden="true">Seine</span>
    <span class="territory__river territory__river--aube" style="--u:.87;--v:.215" aria-hidden="true">Aube</span>
  </div>
  <figcaption class="territory__caption">
    <span>Relief et cours d'eau : IGN (RGE ALTI, BD TOPO) · relief exagéré pour la lisibilité · <?= nombre($geo['widthKm'] ?? 63) ?> × <?= nombre($geo['heightKm'] ?? 46) ?> km</span>
  </figcaption>
</figure>
