<?php
/**
 * Vidéo YouTube (lecture au premier clic) ou fichier MP4 hébergé.
 * Affiche : miniature d'origine hébergée sur le site si fournie ($poster), sinon la miniature YouTube.
 * @var string $url  @var string $title  @var ?string $duration  @var ?string $transcript
 * @var ?string $poster  stem d'image locale (ex. 'video/presentation')  @var string $id
 */
$duration ??= null;
$transcript ??= null;
$poster ??= null;
$id ??= 'video';
$isMp4 = (bool) preg_match('#\.(mp4|webm)(\?.*)?$#i', $url);
$embed = $isMp4 ? null : youtube_embed($url);
if (!$isMp4 && !$embed) {
    return;
}
$posterUrl = $poster && str_starts_with($poster, '/') ? $poster : null;   // chemin direct (ex. /assets/video/affiche.webp)
$hasPoster = $posterUrl || ($poster && img_widths($poster));
// Fichier hébergé : on propose aussi le WebM voisin (plus léger) s'il existe.
$webm = null;
if ($isMp4 && str_starts_with($url, '/assets/') && str_ends_with(strtolower($url), '.mp4')) {
    $cand = substr($url, 0, -4) . '.webm';
    $webm = is_file(PUBLIC_DIR . $cand) ? asset(substr($cand, 8)) : null;
}
preg_match('#/embed/([A-Za-z0-9_-]+)#', (string) $embed, $ytm);
?>
<figure class="video" id="<?= e($id) ?>">
  <?php if ($isMp4): ?>
    <video class="video__media" controls muted playsinline preload="metadata" data-autoplay<?= $hasPoster ? ' poster="' . e($posterUrl ?? img_base($poster)[1] . '-' . max(img_widths($poster)) . '.webp') . '"' : '' ?>>
      <?php if ($webm): ?><source src="<?= e($webm) ?>" type="video/webm"><?php endif; ?>
      <source src="<?= e($url) ?>" type="video/<?= str_ends_with(strtolower((string) parse_url($url, PHP_URL_PATH)), '.webm') ? 'webm' : 'mp4' ?>">
    </video>
  <?php else: ?>
    <div class="video__media embed" data-embed="<?= e($embed . '&autoplay=1') ?>" data-title="<?= e($title) ?>">
      <button class="video__poster" type="button" data-embed-load aria-label="Lire la vidéo : <?= e($title) ?><?= $duration ? ' (' . e($duration) . ')' : '' ?>">
        <?php if ($posterUrl): ?>
          <img src="<?= e($posterUrl) ?>" alt="" loading="lazy" width="1920" height="1080">
        <?php elseif ($hasPoster): ?>
          <?= picture($poster, '(min-width: 1024px) 56vw, 100vw', '') ?>
        <?php else: ?>
          <img src="https://i.ytimg.com/vi/<?= e($ytm[1] ?? '') ?>/hqdefault.jpg" alt="" loading="lazy" width="480" height="360">
        <?php endif; ?>
        <span class="video__icon" aria-hidden="true"><?= icon('play') ?></span>
        <?php if ($duration): ?><span class="video__duration" aria-hidden="true"><?= e($duration) ?></span><?php endif; ?>
      </button>
    </div>
  <?php endif; ?>
  <figcaption class="video__caption">
    <span><?= e($title) ?><?= !$isMp4 ? ' · YouTube' : '' ?></span>
    <?php if ($transcript): ?>
    <details class="video__transcript">
      <summary>Lire la transcription</summary>
      <div><?= clean_html(nl2br(e($transcript), false)) ?></div>
    </details>
    <?php endif; ?>
  </figcaption>
</figure>
