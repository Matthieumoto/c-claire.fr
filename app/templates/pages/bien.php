<?php
/** @var App\Properties\Property $p */
$imgs = $p->images();
$e = $p->d['energy'] ?? null;
$name = $p->name();
$facts = [];
$facts[] = ['Prix', $p->priceLabel()];
if ($p->d['surface']) { $facts[] = ['Surface', m2($p->d['surface'])]; }
if ($p->d['rooms']) { $facts[] = ['Pièces', (string) $p->d['rooms']]; }
if ($p->d['bedrooms']) { $facts[] = ['Chambres', (string) $p->d['bedrooms']]; }
if ($p->d['landSurface']) { $facts[] = ['Terrain', m2($p->d['landSurface'])]; }
if ($e && $e['dpe']) { $facts[] = ['DPE', '<span class="dpe-chip"><i style="background:' . dpe_color($e['dpe']) . '" aria-hidden="true"></i>' . e($e['dpe']) . '</span>', true]; }
elseif ($e && $e['status']) { $facts[] = ['DPE', e($e['status']), true]; }
$video = youtube_embed($p->d['video'] ?? null);
$tour = tour_embed($p->d['virtualTour'] ?? null);
$visite3d = $p->isActive() ? visite_3d($p->ref()) : null;
$galleryData = array_map(fn ($img, $i) => [
    'src' => $img['variants']['webp'][max(array_keys($img['variants']['webp'] ?? [0 => 0]))] ?? $img['src'],
    'thumb' => $img['small'] ?? $img['large'] ?? $img['src'],
    'alt' => $p->altFor($i),
], $imgs, array_keys($imgs));
$scale = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
?>
<div class="bien-top wrap">
  <nav class="breadcrumbs" aria-label="Fil d'Ariane"><ol><li><a href="/">Accueil</a></li><li><a href="/biens">Biens à vendre</a></li><li aria-current="page"><?= e($p->displayName()) ?></li></ol></nav>
  <?php if (!$p->isActive()): ?>
  <div class="inactive-note" role="status">
    <p><strong>Ce bien n'est plus disponible.</strong> Il a été vendu ou retiré de la vente.</p>
    <a class="btn btn--light btn--small" href="/biens">Voir les biens en vente</a>
  </div>
  <?php endif; ?>
  <?php if ($imgs): ?>
  <div class="gallery" data-gallery>
    <a class="gallery__main" href="<?= e($imgs[0]['src']) ?>" data-gallery-open="0" aria-label="Agrandir la photo 1 sur <?= count($imgs) ?>">
      <?= property_image($imgs[0], '(min-width: 960px) 66vw, calc(100vw - 40px)', $p->altFor(0), ['loading' => 'eager', 'fetchpriority' => 'high', 'imgClass' => 'gallery__hero', 'attrs' => 'style="view-transition-name: bien-photo"']) ?>
    </a>
    <?php if (count($imgs) > 2): ?>
    <div class="gallery__side">
      <?php foreach ([1, 2] as $i): ?>
      <a href="<?= e($imgs[$i]['src']) ?>" data-gallery-open="<?= $i ?>" aria-label="Agrandir la photo <?= $i + 1 ?> sur <?= count($imgs) ?>"><?= property_image($imgs[$i], '(min-width: 960px) 30vw, 50vw', $p->altFor($i)) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <button class="gallery__open" type="button" data-gallery-open="0"><?= icon('grid') ?><span>Les <?= count($imgs) ?> photos</span></button>
    <?php if ($tour || $video || $visite3d): ?>
    <div class="gallery__media-btns">
      <?php if ($visite3d): ?><a href="#maquette-3d"><?= icon('cube') ?><span>En 3D</span></a><?php endif; ?>
      <?php if ($tour): ?><a href="#visite-virtuelle"><?= icon('cube') ?><span>Visite virtuelle</span></a><?php endif; ?>
      <?php if ($video): ?><a href="#video"><?= icon('play') ?><span>Vidéo</span></a><?php endif; ?>
    </div>
    <?php endif; ?>
    <script type="application/json" data-gallery-images><?= json_encode($galleryData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  </div>
  <?php endif; ?>
</div>

<div class="bien-layout wrap">
  <article class="bien-main" aria-labelledby="bien-titre">
    <header class="bien-head">
      <p class="bien-head__place">
        <span><?= e($p->city()) ?> (<?= e($p->d['postalCode']) ?>)</span>
        <?php foreach ($p->badges() as $b): ?><span class="badge"><?= e($b) ?></span><?php endforeach; ?>
      </p>
      <h1 class="bien-head__title" id="bien-titre">
        <span class="bien-head__name"><?= e($p->displayName()) ?></span>
        <span class="bien-head__desc"><?= $name ? e($p->typeLabel()) . ' · ' : '' ?><?= $p->d['rooms'] ? e($p->d['rooms'] . ' ' . pluriel((int) $p->d['rooms'], 'pièce')) . ' · ' : '' ?><?= $p->d['surface'] ? m2($p->d['surface']) . ' · ' : '' ?><?= e($p->city()) ?></span>
      </h1>
      <dl class="facts">
        <?php foreach ($facts as $f): ?>
        <div><dt><?= e($f[0]) ?></dt><dd><?= !empty($f[2]) ? $f[1] : e($f[1]) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </header>

    <?php if ($p->d['description']): ?>
    <section class="bien-block" aria-labelledby="t-desc">
      <h2 class="bien-block__title" id="t-desc">Description</h2>
      <div class="bien-desc"><?= $p->d['description'] ?></div>
      <?php if ($p->d['highlights']): ?>
      <ul class="highlights" aria-label="Points forts"><?php foreach ($p->d['highlights'] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="bien-block" aria-labelledby="t-carac">
      <h2 class="bien-block__title" id="t-carac">Caractéristiques</h2>
      <dl class="spec">
        <?php foreach ($p->d['features'] as [$label, $value]): ?>
        <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
        <?php endforeach; ?>
        <?php if ($p->d['annexes']): ?><div><dt>Annexes</dt><dd><?= e(implode(', ', $p->d['annexes'])) ?></dd></div><?php endif; ?>
        <div><dt>Référence</dt><dd><?= e($p->ref()) ?></dd></div>
      </dl>
    </section>

    <?php if ($p->d['roomsDetail']): ?>
    <section class="bien-block" aria-labelledby="t-pieces">
      <h2 class="bien-block__title" id="t-pieces">Pièce par pièce</h2>
      <div class="table-scroll">
        <table class="rooms">
          <thead><tr><th scope="col">Pièce</th><th scope="col">Niveau</th><th scope="col">Surface</th></tr></thead>
          <tbody>
            <?php foreach ($p->d['roomsDetail'] as $r): ?>
            <tr><td><?= e($r['label']) ?></td><td><?= e($r['level']) ?></td><td><?= $r['surface'] ? m2($r['surface']) : '—' ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($visite3d): ?>
    <section class="bien-block" id="maquette-3d" aria-labelledby="t-3d">
      <h2 class="bien-block__title" id="t-3d">La maison en 3D</h2>
      <div class="visite3d">
        <a class="visite3d__image" href="<?= e($visite3d['url']) ?>" rel="noopener" target="_blank" tabindex="-1" aria-hidden="true"><img src="<?= e(asset($visite3d['image'])) ?>" alt="" width="2000" height="1250" loading="lazy" decoding="async"></a>
        <div class="visite3d__texte">
          <p>Passez les portes, montez à l'étage, changez les meubles et la couleur des murs, puis envoyez votre version à vos proches.</p>
          <a class="btn" href="<?= e($visite3d['url']) ?>" rel="noopener" target="_blank"><span>Entrer dans la maison</span><?= icon('arrow-out') ?><span class="visually-hidden"> (nouvel onglet)</span></a>
          <p class="visite3d__note">Images de synthèse : meubles, décoration et jardin sont des propositions. Maquette indicative, non contractuelle.</p>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($tour || $video): ?>
    <section class="bien-block" aria-labelledby="t-media">
      <h2 class="bien-block__title" id="t-media">Visiter en ligne</h2>
      <div class="embeds<?= ($tour && $video) ? ' embeds--2' : '' ?>">
        <?php if ($tour): ?>
        <div class="embed" id="visite-virtuelle" data-embed="<?= e($tour) ?>" data-title="Visite virtuelle de <?= e($p->displayName()) ?>">
          <div class="embed__facade">
            <?= icon('cube') ?>
            <button class="btn" type="button" data-embed-load><span>Lancer la visite virtuelle</span></button>
            <p>La visite est hébergée par Giraffe360, qui peut déposer des cookies une fois lancée.</p>
          </div>
        </div>
        <?php endif; ?>
        <?php if ($video): ?>
        <div class="embed" id="video" data-embed="<?= e($video) ?>" data-title="Vidéo de <?= e($p->displayName()) ?>">
          <div class="embed__facade">
            <?= icon('play') ?>
            <button class="btn" type="button" data-embed-load><span>Lire la vidéo</span></button>
            <p>La vidéo est hébergée par YouTube (mode confidentialité renforcée). En la lançant, vous acceptez les conditions de YouTube.</p>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="bien-block" aria-labelledby="t-energie">
      <h2 class="bien-block__title" id="t-energie">Performance énergétique</h2>
      <?php if ($e && ($e['dpe'] || $e['ges'])): ?>
      <div class="energy">
        <div class="energy__classes">
          <?php foreach (['dpe' => 'Consommation énergétique (DPE)', 'ges' => 'Émissions de gaz à effet de serre (GES)'] as $k => $label): if (!$e[$k]) { continue; } ?>
          <div class="energy__class">
            <span class="energy__label" id="lbl-<?= $k ?>"><?= e($label) ?></span>
            <div class="energy__scale" role="img" aria-labelledby="lbl-<?= $k ?>" aria-describedby="val-<?= $k ?>">
              <?php foreach ($scale as $l): ?><span<?= $l === $e[$k] ? ' class="is-current' . ($k === 'ges' && in_array($l, ['D', 'E', 'F', 'G'], true) ? ' is-dark' : '') . '" style="background:' . ($k === 'dpe' ? dpe_color($l) : ges_color($l)) . '"' : '' ?>><?= $l ?></span><?php endforeach; ?>
            </div>
            <span class="visually-hidden" id="val-<?= $k ?>">Classe <?= e($e[$k]) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if ($e['costMin'] && $e['costMax']): ?>
        <p class="energy__note">Montant estimé des dépenses annuelles d'énergie pour un usage standard : entre <strong><?= euros($e['costMin']) ?></strong> et <strong><?= euros($e['costMax']) ?></strong><?= $e['costYears'] ? ' (prix de l\'énergie ' . e($e['costYears']) . ')' : '' ?>.</p>
        <?php endif; ?>
        <?php if ($e['excessive']): ?><p class="energy__note"><strong>Logement à consommation énergétique excessive.</strong></p><?php endif; ?>
        <?php if (!empty($e['dpeImage']) || !empty($e['gesImage'])): ?>
        <div class="energy__imgs">
          <?php if (!empty($e['dpeImage'])): ?><img src="<?= e($e['dpeImage']) ?>" alt="Étiquette énergie : classe <?= e($e['dpe'] ?? '') ?>" loading="lazy" width="220" height="220"><?php endif; ?>
          <?php if (!empty($e['gesImage'])): ?><img src="<?= e($e['gesImage']) ?>" alt="Étiquette climat : classe <?= e($e['ges'] ?? '') ?>" loading="lazy" width="220" height="220"><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php elseif ($e && $e['status']): ?>
      <p class="energy__note"><?= e($e['status']) ?>.</p>
      <?php else: ?>
      <p class="energy__note">Information non communiquée par l'annonce source. Demandez-la à Claire.</p>
      <?php endif; ?>
    </section>

    <section class="bien-block" aria-labelledby="t-legal">
      <h2 class="bien-block__title" id="t-legal">Informations légales</h2>
      <div class="legal-box">
        <p>Prix : <strong><?= $p->priceLabel() ?></strong><?= $p->feesLabel() ? ' — ' . e($p->feesLabel()) : '' ?></p>
        <?php if ($p->d['notaryFees']): ?><p>Frais de notaire estimés par l'agence : <?= euros($p->d['notaryFees']) ?>.</p><?php endif; ?>
        <?= $p->d['legal'] ?>
        <p><a href="https://www.georisques.gouv.fr/" rel="noopener" target="_blank">Consulter Géorisques</a> · <a href="<?= e($site['liens']['honoraires']) ?>" rel="noopener" target="_blank">Barème des honoraires (PDF)</a></p>
      </div>
    </section>

    <section class="bien-block" aria-labelledby="t-loc">
      <h2 class="bien-block__title" id="t-loc">Localisation</h2>
      <div class="bien-location">
        <div>
          <p class="bien-desc">Le bien se situe à <strong><?= e($p->city()) ?></strong> (<?= e($p->d['postalCode']) ?>)<?= ($commune && $commune['distanceKm'] > 0) ? ', à ' . nombre($commune['distanceKm'], 1) . ' km de Romilly-sur-Seine' : '' ?>. L'adresse exacte est communiquée lors de la prise de rendez-vous.</p>
          <?php if ($commune && !empty($commune['publie'])): ?><p class="spaced"><a class="link-arrow" href="/immobilier/<?= e($commune['slug']) ?>">Le marché immobilier à <?= e($commune['nom']) ?><?= icon('arrow') ?></a></p><?php endif; ?>
        </div>
        <?php if ($commune): ?>
          <?= App\View::partial('partials/territory', ['sector' => $sector, 'theme' => 'light', 'highlight' => $commune['nom'], 'webgl' => false]) ?>
        <?php endif; ?>
      </div>
    </section>
  </article>

  <aside class="bien-aside" aria-label="Contacter Claire au sujet de ce bien">
    <div class="aside-card">
      <p class="aside-card__price"><?= $p->priceLabel() ?></p>
      <?php if ($p->feesLabel()): ?><p class="aside-card__fees"><?= e($p->feesLabel()) ?></p><?php endif; ?>
      <a class="btn btn--large" href="#contact-bien" data-preset-projet="visite"><span>Organiser une visite</span><?= icon('arrow') ?></a>
      <a class="btn btn--ghost" href="#contact-bien" data-preset-projet="question"><span>Poser une question à Claire</span></a>
      <?php if (http_url($p->d['sourceUrl'] ?? null) !== '' && $p->isActive()): ?>
      <a class="btn btn--joya" href="<?= e(http_url($p->d['sourceUrl'])) ?>" rel="noopener" target="_blank"><span>Voir la fiche sur joya.immo</span><?= icon('arrow-out') ?><span class="visually-hidden"> (nouvel onglet)</span></a>
      <?php endif; ?>
      <div class="aside-card__agent">
        <?= picture('claire/claire-avatar', '56px', '', ['width' => 56, 'height' => 56]) ?>
        <p><strong>Claire KREMER</strong><br><?= contact_link('tel', 'encre') ?></p>
      </div>
    </div>
    <?php if (http_url($p->d['sourceUrl'] ?? null) !== ''): ?>
    <p class="aside-source">
      <span>Réf. <?= e($p->ref()) ?> · annonce publiée au sein du réseau Joya.</span>
    </p>
    <?php endif; ?>
  </aside>
</div>

<section class="section section--stone bien-contact" id="contact-bien" aria-labelledby="t-contact">
  <div class="wrap form-layout">
    <div class="form-layout__intro">
      <p class="eyebrow">Réf. <?= e($p->ref()) ?></p>
      <h2 class="h2" id="t-contact"><?= $name ? 'Visiter ' . e($name) : 'Visiter ce bien' ?></h2>
      <p class="lead">Dites-moi quand vous êtes disponible, ou posez votre question : je vous réponds personnellement.</p>
      <p><?= contact_link('tel', 'encre') ?></p>
    </div>
    <div>
      <?= App\View::partial('partials/bien-form', ['p' => $p, 'token' => $token]) ?>
    </div>
  </div>
</section>

<?php if ($others): ?>
<section class="related wrap" aria-labelledby="t-autres">
  <header class="section-head section-head--split">
    <h2 class="h2" id="t-autres"><?= count(App\Properties\PropertyRepository::byCity($p->city(), $p->ref())) ? 'Aussi à ' . e($p->city()) : 'D\'autres biens' ?></h2>
    <div class="section-head__aside"><a class="link-arrow" href="/biens">Tous les biens<?= icon('arrow') ?></a></div>
  </header>
  <div class="related__grid">
    <?php foreach ($others as $o): ?><?= App\View::partial('partials/property-card', ['p' => $o, 'h' => 'h3', 'sizes' => '(min-width: 1520px) 460px, (min-width: 720px) 30vw, calc(100vw - 40px)']) ?><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($p->isActive()): ?>
<div class="bien-bar" data-bien-bar>
  <span class="bien-bar__price"><?= $p->priceLabel() ?></span>
  <a class="btn btn--small" href="#contact-bien" data-preset-projet="visite">Organiser une visite</a>
</div>
<?php endif; ?>
