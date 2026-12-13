<?php
// php tests/blog.php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Blog;

$fail = 0;
$check = function (string $name, bool $ok) use (&$fail) {
    echo ($ok ? 'ok    ' : 'ÉCHEC ') . $name . "\n";
    $fail += $ok ? 0 : 1;
};

$valid = [
    'titre' => 'Titre', 'description' => 'Description', 'date' => '2026-01-10', 'publie' => true,
    'questions' => [['question' => 'Combien ça coûte ?', 'reponse' => ['Cela dépend.']]],
    'sources' => [['titre' => 'Un', 'url' => 'https://www.service-public.fr/a'], ['titre' => 'Deux', 'url' => 'https://www.anil.org/b']],
];
$dir = sys_get_temp_dir() . '/blog-' . bin2hex(random_bytes(4));
mkdir($dir);
$put = fn (string $f, array $a) => file_put_contents("$dir/$f.json", json_encode($a));
$put('valide', $valid);
$put('plus-recent', ['date' => '2026-02-01'] + $valid);
$put('brouillon', ['publie' => false] + $valid);
$put('futur', ['date' => '2027-01-01'] + $valid);
$put('sans-question', ['questions' => []] + $valid);
$put('sans-reponse', ['questions' => [['question' => 'Pourquoi ?', 'reponse' => ['  ']]]] + $valid);
$put('pas-une-question', ['questions' => [['question' => 'Les prix', 'reponse' => ['Texte.']]]] + $valid);
$put('date-fausse', ['date' => '2026-02-31'] + $valid);
$put('_modele', $valid);
file_put_contents("$dir/casse.json", '{');

$slugs = array_column(Blog::published($dir, '2026-03-01'), 'slug');
$check('garde les articles valides, du plus récent au plus ancien', $slugs === ['plus-recent', 'valide']);
$check('publié le jour même', Blog::find('valide', $dir, '2026-01-10') !== null);
$check('brouillon introuvable', Blog::find('brouillon', $dir, '2026-03-01') === null);
$check('slug piégé refusé', Blog::find('../site', $dir, '2026-03-01') === null);
$check('dossier absent', Blog::published($dir . '/absent', '2026-03-01') === []);
$check('sans question : erreur expliquée', str_contains(implode(' ', Blog::errors(['questions' => []] + $valid)), 'question'));
$check('article valide : aucune erreur', Blog::errors($valid) === []);
$check('types faux : erreurs sans plantage', Blog::errors(['titre' => [], 'questions' => 'x']) !== []);

$html = Blog::html(['<script>alert(1)</script>', 'Voir [GymLeague](https://gymleague.fr/) et [estimer](/estimation).', "- un\n- deux", '[x](javascript:alert(1))', '[y](//evil.test)']);
$check('HTML échappé', !str_contains($html, '<script>'));
$check('lien externe', str_contains($html, '<a href="https://gymleague.fr/" rel="noopener">GymLeague</a>'));
$check('lien interne', str_contains($html, '<a href="/estimation">estimer</a>'));
$check('liste', str_contains($html, '<ul><li>un</li><li>deux</li></ul>'));
$check('liens dangereux non créés', !str_contains($html, 'href="javascript') && !str_contains($html, 'href="//'));

$check('date avec caractère nul : erreur sans plantage', Blog::errors(['date' => "2026-01-10\0"] + $valid) !== []);
foreach (["\u{00A0}", "\u{200B}"] as $vide) {
    $check('réponse invisible refusée', Blog::errors(['questions' => [['question' => 'Pourquoi ?', 'reponse' => [$vide]]]] + $valid) !== []);
}
$check('question réduite à « ? » refusée', Blog::errors(['questions' => [['question' => '?', 'reponse' => ['Texte.']]]] + $valid) !== []);
$check('lien avec antislash non créé', !str_contains(Blog::html(['[x](/\\evil.test)']), '<a '));

$check('une seule source : refusé', Blog::errors(['sources' => [$valid['sources'][0]]] + $valid) !== []);
$check('source non https : refusée', Blog::errors(['sources' => [['titre' => 'x', 'url' => 'javascript:alert(1)'], $valid['sources'][0]]] + $valid) !== []);
$page = App\View::partial('pages/article', ['a' => ['slug' => 'x'] + $valid]);
$check('signature de fin, une seule fois', substr_count($page, 'Par <a href="/claire" rel="author">Claire KREMER</a>') === 1);
$check('sources affichées', str_contains($page, 'href="https://www.anil.org/b"'));

// Photos et schémas
$img = ['image' => ['stem' => 'lieux/romilly-villas', 'alt' => 'Villas à Romilly']];
$check('photo reconnue', Blog::photo($img + $valid) === $img['image']);
foreach (['../../x', 'lieux/*', 'autre/x', "lieux/x\n"] as $stem) {
    $check('photo au chemin refusé : ' . trim($stem), Blog::photo(['image' => ['stem' => $stem, 'alt' => 'x']]) === null);
}
$check('photo sans description refusée', Blog::photo(['image' => ['stem' => 'lieux/romilly-villas', 'alt' => ' ']]) === null);
$check('schéma absent', Blog::schema(['slug' => 'absent', 'schema' => ['alt' => 'x']]) === null);
$check('schéma au slug piégé refusé', Blog::schema(['slug' => '../favicon', 'schema' => ['alt' => 'x']]) === null);
$sch = ['slug' => 'frais-de-notaire-aube', 'schema' => ['alt' => 'Répartition des frais']];
$check('schéma trouvé', str_starts_with(Blog::schema($sch)['url'] ?? '', '/assets/img/blog/frais-de-notaire-aube.svg?v='));
$page = App\View::partial('pages/article', ['a' => $sch + $img + $valid]);
$check('article : photo et schéma affichés', str_contains($page, 'romilly-villas-') && str_contains($page, 'alt="Répartition des frais"'));
$list = App\View::partial('pages/blog', ['articles' => [$sch + $valid, ['slug' => 'x'] + $img + $valid]]);
$check('liste : une image par carte', substr_count($list, '<img ') === 2);

$ill = ['slug' => 'sport-a-la-maison-quelle-piece', 'illustration' => ['alt' => 'Salle de sport dessinée']];
$check('illustration trouvée', str_contains(Blog::illustration($ill)['url'] ?? '', 'quelle-piece-illu.svg?v='));
$check('illustration au slug piégé refusée', Blog::illustration(['slug' => '../x'] + $ill) === null);
$list = App\View::partial('pages/blog', ['articles' => [$ill + $img + $valid]]);
$check('illustration affichée à la place de la photo', str_contains($list, '-illu.svg') && !str_contains($list, 'romilly-villas-'));

array_map('unlink', glob("$dir/*"));
rmdir($dir);
exit($fail ? 1 : 0);
