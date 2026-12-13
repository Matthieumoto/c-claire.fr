<?php
$nav = [
    'biens' => ['/biens', 'Biens à vendre'],
    'estimation' => ['/estimation', 'Estimation'],
    'claire' => ['/claire', 'Claire'],
    'secteur' => ['/secteur', 'Secteur'],
    'contact' => ['/contact', 'Contact'],
];
// Le lien n'apparaît qu'à partir du premier article publié.
if (App\Blog::published() !== []) {
    $nav = array_slice($nav, 0, 4) + ['blog' => ['/blog', 'Blog']] + $nav;
}
$current = ['bien' => 'biens', 'commune' => 'secteur', 'article' => 'blog'][$page] ?? $page;
$tel = $site['contact']['telephone'];
?>
<header class="site-header" data-header>
  <div class="site-header__inner">
    <a class="brand" href="/" aria-label="Claire KREMER, immobilier à Romilly-sur-Seine — accueil">
      <span class="brand__name">Claire KREMER</span>
    </a>
    <nav class="nav" aria-label="Navigation principale">
      <ul class="nav__list">
        <?php foreach ($nav as $key => [$href, $label]): ?>
        <li><a class="nav__link" href="<?= $href ?>"<?= $current === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="site-header__actions">
      <a class="header-tel" href="<?= e(tel_href($tel)) ?>"><?= icon('phone') ?><span><?= e($tel) ?></span></a>
      <a class="btn btn--small" href="/estimation">Estimer mon bien</a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-mobile" data-menu-toggle>
        <span class="menu-toggle__label">Menu</span>
        <span class="menu-toggle__lines" aria-hidden="true"><span></span><span></span></span>
      </button>
    </div>
  </div>
</header>
<div class="mobile-menu" id="menu-mobile" data-menu hidden>
  <nav aria-label="Menu">
    <ol class="mobile-menu__list">
      <li><a href="/"<?= $current === 'accueil' ? ' aria-current="page"' : '' ?>>Accueil</a></li>
      <?php foreach ($nav as $key => [$href, $label]): ?>
      <li><a href="<?= $href ?>"<?= $current === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ol>
  </nav>
  <div class="mobile-menu__contact">
    <a href="<?= e(tel_href($tel)) ?>"><?= e($tel) ?></a>
    <a href="mailto:<?= e($site['contact']['email']) ?>"><?= e($site['contact']['email']) ?></a>
  </div>
</div>
