<?php
use App\Content;

$h = $site['accueil'];
$annees = Content::annees();
$total = $stats['total'];
$sectorCommunes = array_values(array_filter($sector, fn ($c) => $c['role'] !== 'repere'));
usort($sectorCommunes, fn ($a, $b) => [$b['role'] === 'centre', $b['biens'], $a['distanceKm']] <=> [$a['role'] === 'centre', $a['biens'], $b['distanceKm']]);
$biensIntro = $h['biensIntro'] ?? '';
$video = $site['video'] ?? [];
?>
<section class="hero" aria-labelledby="hero-title">
  <div class="hero__text">
    <p class="eyebrow hero__eyebrow"><?= e($h['surtitre']) ?></p>
    <h1 class="hero__title" id="hero-title"><?= e($h['titre']) ?></h1>
    <p class="hero__lead"><?= e($h['intro']) ?></p>
    <div class="hero__actions">
      <a class="btn btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
      <?php if ($total): ?>
      <a class="link-arrow" href="/biens">Voir les <?= $total ?> biens à vendre<?= icon('arrow') ?></a>
      <?php else: ?>
      <a class="link-arrow" href="/biens">Voir les biens à vendre<?= icon('arrow') ?></a>
      <?php endif; ?>
    </div>
    <p class="byline">
      <?= picture('claire/claire-avatar', '48px', '', ['class' => 'byline__photo', 'width' => 48, 'height' => 48]) ?>
      <span><strong>Claire KREMER</strong> · agent immobilier, réseau Joya<br><a href="<?= e(tel_href($site['contact']['telephone'])) ?>"><?= e($site['contact']['telephone']) ?></a></span>
    </p>
  </div>
  <div class="hero__media">
    <?= picture('lieux/romilly-villa', '(min-width: 960px) 46vw, 100vw', 'Villa de brique et de pierre à Romilly-sur-Seine, sous les tilleuls', [
        'loading' => 'eager', 'fetchpriority' => 'high', 'width' => 1800, 'height' => 2250, 'imgClass' => 'hero__img',
    ]) ?>
    <p class="hero__caption">Romilly-sur-Seine</p>
  </div>
</section>

<?php if (!empty($video['promo'])): ?>
<section class="section section--promo" aria-label="<?= e($video['promoTitre'] ?: 'Vidéo de présentation') ?>">
  <div class="wrap">
    <?= App\View::partial('partials/video', ['url' => $video['promo'], 'title' => $video['promoTitre'] ?: 'Claire KREMER, immobilier à Romilly-sur-Seine', 'poster' => $video['promoAffiche'] ?: null, 'id' => 'video-promo']) ?>
  </div>
</section>
<?php endif; ?>

<section class="section section--biens" aria-labelledby="biens-title">
  <div class="wrap">
    <header class="section-head section-head--split">
      <div>
        <p class="eyebrow reveal"><?= e($h['biensSurtitre']) ?></p>
        <h2 class="h2 reveal" id="biens-title"><?= e($total ? $h['biensTitre'] : 'Les biens de Claire') ?></h2>
      </div>
      <?php if ($total): ?>
      <div class="section-head__aside reveal">
        <?php if ($biensIntro): ?><p class="lead"><?= e($biensIntro) ?></p><?php endif; ?>
        <a class="link-arrow" href="/biens">Tous les biens <span class="count"><?= $total ?></span><?= icon('arrow') ?></a>
      </div>
      <?php endif; ?>
    </header>

    <?php if ($featured): ?>
    <div class="featured">
      <?php foreach ($featured as $i => $p): ?>
        <?= App\View::partial('partials/property-card', [
            'p' => $p, 'h' => 'h3', 'variant' => $i === 0 ? 'large' : '',
            'sizes' => $i === 0 ? '(min-width: 1520px) 840px, (min-width: 960px) 54vw, calc(100vw - 40px)' : '(min-width: 1520px) 470px, (min-width: 960px) 30vw, calc(100vw - 40px)', 'eager' => $i === 0,
        ]) ?>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-source reveal">
      <p class="lead">Mes annonces sont publiées sur le site du réseau Joya, avec photos, visites virtuelles et diagnostics.</p>
      <a class="btn" href="<?= e($site['liens']['joyaAnnonces']) ?>" rel="noopener" target="_blank"><span>Voir mes annonces sur joya.immo</span><?= icon('arrow-out') ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section--claire" aria-labelledby="claire-title">
  <div class="claire-block wrap">
    <div class="claire-block__media reveal-img">
      <?= picture('claire/claire-buste', '(min-width: 960px) 38vw, 90vw', 'Claire KREMER, agent immobilier, en blazer bleu marine', ['width' => 1576, 'height' => 1970, 'jpg' => false]) ?>
    </div>
    <div class="claire-block__text">
      <p class="eyebrow reveal"><?= e($h['claireSurtitre']) ?></p>
      <h2 class="h2 claire-block__title reveal" id="claire-title"><span class="guillemet">«&nbsp;</span><?= e(rtrim($h['claireTitre'], '.')) ?><span class="guillemet">&nbsp;»</span></h2>
      <p class="lead reveal"><?= e($h['claireTexte']) ?></p>
      <dl class="figure reveal">
        <dt>Dans l'immobilier depuis <?= (int) $site['identite']['depuis'] ?></dt>
        <dd><span data-count="<?= $annees ?>"><?= $annees ?></span> ans</dd>
      </dl>
      <a class="link-arrow reveal" href="/claire">Mon parcours, ma façon de travailler<?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<section class="section section--romilly" aria-labelledby="romilly-title">
  <div class="wrap romilly">
    <div class="romilly__text">
      <p class="eyebrow reveal"><?= e($h['romillySurtitre'] ?? 'Romilly-sur-Seine') ?></p>
      <h2 class="h2 reveal" id="romilly-title"><?= e($h['romillyTitre'] ?? '') ?></h2>
      <?php if (!empty($h['romillyCitation'])): ?><blockquote class="romilly__quote reveal"><p><?= e($h['romillyCitation']) ?></p></blockquote><?php endif; ?>
      <?php if (!empty($h['romillyTexte'])): ?><p class="lead reveal"><?= e($h['romillyTexte']) ?></p><?php endif; ?>
      <a class="link-arrow reveal" href="/immobilier/romilly-sur-seine">L'immobilier à Romilly-sur-Seine<?= icon('arrow') ?></a>
    </div>
    <?php if (!empty($video['presentation'])): ?>
    <div class="romilly__video reveal">
      <?= App\View::partial('partials/video', ['url' => $video['presentation'], 'title' => $video['presentationTitre'] ?? 'Claire KREMER', 'duration' => $video['presentationDuree'] ?? null, 'transcript' => $video['transcription'] ?? null, 'poster' => 'video/presentation', 'id' => 'video-claire']) ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section--method" aria-labelledby="method-title">
  <div class="wrap">
    <header class="section-head">
      <p class="eyebrow reveal"><?= e($h['methodeSurtitre']) ?></p>
      <h2 class="h2 reveal" id="method-title"><?= e($h['methodeTitre']) ?></h2>
    </header>
    <ol class="steps">
      <?php foreach ($h['etapes'] as $i => $s): ?>
      <li class="steps__item reveal" style="--i:<?= $i ?>">
        <span class="steps__num" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <h3 class="steps__title"><?= e($s['titre']) ?></h3>
        <p><?= e($s['texte']) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section section--ink section--estimate" aria-labelledby="estimate-title">
  <div class="wrap estimate">
    <div class="estimate__text">
      <p class="eyebrow eyebrow--light reveal">Estimation offerte</p>
      <h2 class="h2 reveal" id="estimate-title"><?= e($h['estimationTitre']) ?></h2>
      <?php if ($market): ?>
      <p class="lead reveal"><?= e(Content::fill($h['estimationTexte'], ['annee' => $market['annee'], 'q1' => html_entity_decode(strip_tags(euros($market['q1PrixM2']))), 'q3' => html_entity_decode(strip_tags(euros($market['q3PrixM2'])))])) ?></p>
      <?php endif; ?>
      <div class="reveal">
        <a class="btn btn--light btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
      </div>
    </div>
    <?php if ($hist && $market): ?>
    <div class="estimate__chart reveal">
      <?= App\View::partial('partials/histogram', ['hist' => $hist, 'stats' => $market, 'theme' => 'dark', 'label' => 'Romilly-sur-Seine']) ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section--ink section--sector" aria-labelledby="sector-title">
  <div class="wrap">
    <header class="section-head section-head--split">
      <div>
        <p class="eyebrow eyebrow--light reveal"><?= e($h['secteurSurtitre']) ?></p>
        <h2 class="h2 reveal" id="sector-title"><?= e($h['secteurTitre']) ?></h2>
      </div>
      <p class="lead section-head__aside reveal"><?= e($h['secteurTexte']) ?></p>
    </header>
    <div class="sector">
      <div class="sector__map reveal">
        <?= App\View::partial('partials/territory', ['sector' => $sector, 'theme' => 'dark']) ?>
      </div>
      <ul class="sector__list" data-commune-list>
        <?php foreach ($sectorCommunes as $c): ?>
        <li class="sector__item reveal" data-commune="<?= e($c['slug']) ?>">
          <?php if (!empty($c['publie'])): ?><a href="/immobilier/<?= e($c['slug']) ?>"><?php endif; ?>
          <span class="sector__name"><?= e($c['nom']) ?></span>
          <span class="sector__meta"><?= $c['role'] === 'centre' ? e($c['departement']) : nombre($c['distanceKm'], 1) . ' km' ?><?= $c['biens'] ? ' · ' . $c['biens'] . ' ' . pluriel($c['biens'], 'bien') : '' ?></span>
          <?php if (!empty($c['publie'])): ?></a><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <a class="link-arrow link-arrow--light reveal" href="/secteur">Découvrir le secteur<?= icon('arrow') ?></a>
  </div>
</section>

<?php if ($testimonials): ?>
<section class="section section--reviews" aria-labelledby="reviews-title">
  <div class="wrap">
    <header class="section-head">
      <p class="eyebrow reveal">Ils en parlent</p>
      <h2 class="h2 reveal" id="reviews-title">Ce sont les clients qui en parlent le mieux.</h2>
    </header>
    <div class="reviews">
      <?php foreach (array_slice($testimonials, 0, 3) as $t): ?>
      <figure class="review reveal">
        <blockquote><p><?= e($t['texte']) ?></p></blockquote>
        <figcaption><strong><?= e($t['auteur']) ?></strong><?php if (!empty($t['commune'])): ?> · <?= e($t['commune']) ?><?php endif; ?><br>
          <span class="review__source"><?= e($t['source'] ?? '') ?><?php if (!empty($t['date'])): ?>, <?= e($t['date']) ?><?php endif; ?></span></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <p class="reviews__note">Avis publiés avec l'accord de leurs auteurs. Ils ne font l'objet d'aucune contrepartie. <?php if (!empty($site['liens']['avis'])): ?><a href="<?= e($site['liens']['avis']) ?>" rel="noopener" target="_blank">Voir tous les avis ↗</a><?php endif; ?></p>
  </div>
</section>
<?php endif; ?>

<section class="section section--final" aria-labelledby="final-title">
  <div class="wrap final">
    <h2 class="final__title reveal" id="final-title"><?= e($h['finTitre']) ?></h2>
    <p class="lead reveal"><?= e($h['finTexte']) ?></p>
    <ul class="final__channels">
      <li class="reveal"><span class="final__label">Appeler</span><a class="final__value" href="<?= e(tel_href($site['contact']['telephone'])) ?>"><?= e($site['contact']['telephone']) ?></a></li>
      <li class="reveal"><span class="final__label">Écrire</span><a class="final__value" href="mailto:<?= e($site['contact']['email']) ?>"><?= e($site['contact']['email']) ?></a></li>
      <li class="reveal"><span class="final__label">Rendez-vous</span><a class="final__value" href="<?= e($site['contact']['rdvUrl']) ?>" rel="noopener" target="_blank">Choisir un créneau<span class="visually-hidden"> (nouvel onglet)</span> ↗</a></li>
    </ul>
    <div class="final__actions reveal">
      <a class="btn btn--large" href="/estimation"><span>Faire estimer mon bien</span><?= icon('arrow') ?></a>
      <a class="btn btn--ghost btn--large" href="/contact#questionnaire"><span>Écrire à Claire</span></a>
    </div>
  </div>
</section>
