<?php
// php tests/security/feed-products-urls.php : nettoyage des URL d'un bien du flux (images comprises).
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Properties\Sources\JsonFeedSource;

$p = JsonFeedSource::cleanUrls([
    'sourceUrl' => 'javascript:alert(1)', 'virtualTour' => 'https://tour.giraffe360.com/x', 'video' => 'data:text/html,x',
    'images' => [
        ['src' => 'javascript:alert(1)'],
        ['src' => 'https://cdn.exemple.fr/a.jpg', 'large' => 'data:x', 'small' => 'https://cdn.exemple.fr/a_s.jpg'],
        'http://cdn.exemple.fr/b.jpg',
        ['src' => 'file:///etc/passwd'],
    ],
]);
check('sourceUrl dangereuse supprimée', $p['sourceUrl'] === null);
check('video dangereuse supprimée', $p['video'] === null);
check('visite https conservée', $p['virtualTour'] === 'https://tour.giraffe360.com/x');
check('images dangereuses retirées', count($p['images']) === 2);
check('large dangereuse remplacée par src', $p['images'][0]['large'] === 'https://cdn.exemple.fr/a.jpg');
check('small valide conservée', $p['images'][0]['small'] === 'https://cdn.exemple.fr/a_s.jpg');
check('image donnée sous forme de chaîne acceptée', $p['images'][1]['src'] === 'http://cdn.exemple.fr/b.jpg');
finish();
