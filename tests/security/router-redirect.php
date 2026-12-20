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

$dispatch = function (string $uri): string {
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_dispatch-child.php') . ' ' . escapeshellarg($uri) . ' 2>&1');
};
$out = $dispatch('/%5Cevil.example/');
check('dispatch(/%5Cevil.example/) : 404', str_contains($out, '@@STATUS=404'));
check('dispatch(/%5Cevil.example/) : pas de redirection (301/302)', !preg_match('/@@STATUS=30\d/', $out));
check('dispatch(/%5Cevil.example/) : le handler n\'est pas appelé', !str_contains($out, 'HANDLER'));
$out = $dispatch('/page/');
check('dispatch(/page/) : redirection canonique conservée', str_contains($out, '@@STATUS=301'));
finish();
