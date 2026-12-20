<?php
// php tests/security/feed-urls.php : seules les URL http(s) du flux sont acceptées.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

foreach (['javascript:alert(1)', ' JaVaScRiPt:alert(1)', 'data:text/html,x', 'file:///etc/passwd', '//evil.example/x', 'ftp://h/x', '', null, 'https://a.fr/"onclick="x', "https://a.fr/\nx"] as $bad) {
    check('URL refusée : ' . json_encode($bad), http_url($bad) === '');
}
check('https accepté', http_url('https://www.joya.immo/vente/x,123') === 'https://www.joya.immo/vente/x,123');
check('http accepté', http_url('http://exemple.fr/photo.jpg') === 'http://exemple.fr/photo.jpg');
finish();
