<?php
/**
 * @var App\Properties\Property $p
 * @var string $h   niveau de titre (h2|h3)
 * @var string $sizes
 * @var string $variant  '' | 'large'
 * @var bool $eager
 */
$h ??= 'h3';
$variant ??= '';
$sizes ??= '(min-width: 960px) 44vw, 100vw';
$img = $p->mainImage();
$dpe = $p->dpe();
$name = $p->name();
?>
<article class="pcard<?= $variant ? ' pcard--' . e($variant) : '' ?><?= !empty($filtered) ? ' is-filtered' : '' ?><?= !empty($offset) ? ' is-offset' : '' ?>"
  data-pcard data-ref="<?= e(strtolower($p->ref())) ?>" data-type="<?= e($p->d['type']) ?>" data-commune="<?= e(slugify($p->city())) ?>"
  data-prix="<?= (int) $p->d['price'] ?>" data-surface="<?= (int) ($p->d['surface'] ?? 0) ?>" data-chambres="<?= (int) ($p->d['bedrooms'] ?? 0) ?>" data-date="<?= (int) ($p->d['publishedAt'] ?? 0) ?>">
  <a class="pcard__link" href="<?= e($p->url()) ?>">
    <div class="pcard__media" data-dir-hover>
      <?php if ($img): ?>
        <?= property_image($img, $sizes, $p->altFor(0), ['imgClass' => 'pcard__img', 'loading' => !empty($eager) ? 'eager' : 'lazy'] + (!empty($priority) ? ['fetchpriority' => 'high'] : [])) ?>
      <?php endif; ?>
      <?php if ($p->badges()): ?>
      <ul class="pcard__badges" aria-label="Statut">
        <?php foreach (array_slice($p->badges(), 0, 2) as $b): ?><li class="badge"><?= e($b) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <span class="pcard__hover" aria-hidden="true"><span>Voir le bien</span><?= icon('arrow') ?></span>
    </div>
    <div class="pcard__body">
      <<?= $h ?> class="pcard__title">
        <span class="pcard__name"><?= e($p->displayName()) ?></span>
        <span class="pcard__facts"><?= e($p->factsLine(false, (bool) $name)) ?></span>
      </<?= $h ?>>
      <p class="pcard__place"><?= e($p->city()) ?></p>
      <p class="pcard__price"><?= $p->priceLabel() ?></p>
      <p class="pcard__meta">
        <?php if ($p->d['landSurface'] ?? null): ?><span>Terrain <?= m2($p->d['landSurface']) ?></span><?php endif; ?>
        <?php if ($dpe): ?><span class="dpe-chip"><i style="background:<?= dpe_color($dpe) ?>" aria-hidden="true"></i>DPE <?= e($dpe) ?></span><?php endif; ?>
        <span>Réf. <?= e($p->ref()) ?></span>
      </p>
      <?php if ($fees = $p->feesLabel(true)): ?><p class="pcard__fees"><?= e($fees) ?></p><?php endif; ?>
    </div>
  </a>
  <?php if (!empty($p->d['sourceUrl']) && $p->isActive()): ?>
  <p class="pcard__joya"><a href="<?= e($p->d['sourceUrl']) ?>" rel="noopener" target="_blank">Voir la fiche sur joya.immo<?= icon('arrow-out') ?><span class="visually-hidden"> (nouvel onglet)</span></a></p>
  <?php endif; ?>
</article>
