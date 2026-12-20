<?php
// php tests/security/download-address.php : téléchargement d'images https vers adresses publiques uniquement.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Properties\HttpClient;

foreach (['127.0.0.1', '10.0.0.5', '172.16.3.4', '192.168.1.1', '169.254.169.254', '0.0.0.0', '100.64.1.1', '240.0.0.1',
    '::1', '::', 'fe80::1', 'fc00::1', 'fd12:3456::1', '::ffff:127.0.0.1', '::ffff:10.0.0.1', '64:ff9b::7f00:1', 'pas une ip'] as $ip) {
    check("adresse non publique : $ip", !HttpClient::isPublicAddress($ip));
}
foreach (['203.0.113.7', '8.8.8.8', '2606:4700:4700::1111', '::ffff:8.8.8.8'] as $ip) {
    check("adresse publique : $ip", HttpClient::isPublicAddress($ip));
}
$dns = fn (array $ips) => fn (string $h): array => $ips;
check('http refusé', HttpClient::publicTarget('http://exemple.fr/a.jpg', $dns(['8.8.8.8'])) === null);
check('file refusé', HttpClient::publicTarget('file:///etc/passwd', $dns(['8.8.8.8'])) === null);
check('hôte résolu en loopback refusé', HttpClient::publicTarget('https://exemple.fr/a.jpg', $dns(['127.0.0.1'])) === null);
check('une adresse privée parmi des publiques refuse', HttpClient::publicTarget('https://exemple.fr/a.jpg', $dns(['8.8.8.8', '10.0.0.1'])) === null);
check('IP littérale privée refusée', HttpClient::publicTarget('https://192.168.0.10/a.jpg') === null);
check('identifiants dans l\'URL refusés', HttpClient::publicTarget('https://u:p@exemple.fr/a.jpg', $dns(['8.8.8.8'])) === null);
check('https public accepté', HttpClient::publicTarget('https://exemple.fr/a.jpg', $dns(['8.8.8.8']))['ips'] === ['8.8.8.8']);
$dest = sys_get_temp_dir() . '/dl-' . bin2hex(random_bytes(3));
check('download() refuse http', HttpClient::download('http://exemple.fr/a.jpg', $dest) === false && !is_file($dest));
check('download() refuse une IP privée', HttpClient::download('https://127.0.0.1/a.jpg', $dest) === false && !is_file($dest));
finish();
