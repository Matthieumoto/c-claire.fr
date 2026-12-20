<?php
// php tests/security/router-redirect.php : pas de redirection vers une autre origine.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Router;

foreach (['/\\evil.example', '//evil.example', "/a\\b", "/a\x00b", "/a\nb"] as $bad) {
    check('chemin refusé : ' . json_encode($bad), !Router::isSafePath($bad));
}
foreach (['/', '/biens', '/blog/un-article', '/a//b'] as $good) {
    check('chemin accepté : ' . $good, Router::isSafePath($good));
}
// Chemin /%5Cevil.example/ : après rawurldecode il contient une barre oblique inverse.
check('%5C décodé est refusé', !Router::isSafePath('/' . trim(rawurldecode('/%5Cevil.example/'), '/')));
finish();
