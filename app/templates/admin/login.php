<section class="a-login">
  <p class="a-mark" aria-hidden="true">CK</p>
  <h1>Espace de Claire</h1>
  <?php if (!$configured): ?>
    <p class="a-flash a-flash--error">L'accès n'est pas encore configuré. Sur le serveur, lancez <code>php bin/admin-password.php</code> puis copiez la ligne obtenue dans le fichier <code>.env</code>.</p>
  <?php else: ?>
  <form method="post" action="/admin/connexion" class="a-form">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
    <label for="mdp">Mot de passe</label>
    <input id="mdp" name="motdepasse" type="password" autocomplete="current-password" required autofocus<?= $error ? ' aria-invalid="true" aria-describedby="mdp-err"' : '' ?>>
    <?php if ($error): ?><p class="a-error" id="mdp-err"><?= e($error) ?></p><?php endif; ?>
    <button class="a-btn" type="submit">Se connecter</button>
  </form>
  <?php endif; ?>
  <p class="a-muted"><a href="/">← Retour au site</a></p>
</section>
