<h1>Photos</h1>
<p class="a-intro">Remplacez une photo du site : elle est recadrée et optimisée automatiquement. N'utilisez que des photos dont vous détenez les droits.</p>
<?php if (!$gd): ?><p class="a-flash a-flash--error">Le serveur ne dispose pas de l'extension de traitement d'images (GD) : contactez l'hébergeur.</p><?php endif; ?>
<div class="a-grid">
  <?php foreach ($slots as $key => $s): ?>
  <section class="a-card">
    <h2><?= e($s['label']) ?></h2>
    <div class="a-photo<?= $s['alpha'] ? ' a-photo--alpha' : '' ?>"><?= picture($s['stem'], '320px', '') ?></div>
    <p class="a-muted"><?= e($s['aide']) ?></p>
    <form method="post" action="/admin/photos" enctype="multipart/form-data" class="a-form">
      <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="slot" value="<?= e($key) ?>">
      <label for="p-<?= e($key) ?>">Nouvelle photo (JPEG, PNG ou WebP)</label>
      <input id="p-<?= e($key) ?>" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
      <button class="a-btn" type="submit">Remplacer</button>
    </form>
    <form method="post" action="/admin/photos"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><input type="hidden" name="slot" value="<?= e($key) ?>"><input type="hidden" name="action" value="restaurer"><button class="a-link" type="submit">Rétablir la photo d'origine</button></form>
  </section>
  <?php endforeach; ?>
</div>
