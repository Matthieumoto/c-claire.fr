<?php
// php tests/visite-3d.php
declare(strict_types=1);
require __DIR__ . '/security/_lib.php';

$list = [
    'VM1' => ['url' => 'https://visites.test/#/bien/vm1', 'image' => 'img/visites-3d/vm3562.webp'],
    'JS' => ['url' => 'javascript:alert(1)', 'image' => 'img/visites-3d/vm3562.webp'],
    'HTTP' => ['url' => 'http://visites.test/', 'image' => 'img/visites-3d/vm3562.webp'],
    'ABSENTE' => ['url' => 'https://visites.test/', 'image' => 'img/visites-3d/absente.webp'],
    'VIDE' => [],
];
check('la maison connue a sa visite', visite_3d('VM1', $list) === $list['VM1']);
check('la casse de la référence ne compte pas', visite_3d('vm1', $list) === $list['VM1']);
check('une maison sans visite n\'affiche rien', visite_3d('VM2', $list) === null);
check('adresse javascript: refusée', visite_3d('JS', $list) === null);
check('adresse non chiffrée refusée', visite_3d('HTTP', $list) === null);
check('image absente : rien plutôt qu\'un cadre cassé', visite_3d('ABSENTE', $list) === null);
check('entrée incomplète ignorée', visite_3d('VIDE', $list) === null);
check('fichier dont le contenu n\'est pas une liste : ignoré', visite_3d('VM1', 5) === null);
check('entrée qui n\'est pas un objet : ignorée', visite_3d('VM1', ['VM1' => 'x']) === null);
check('valeurs du mauvais type : ignorées', visite_3d('VM1', ['VM1' => ['url' => ['a'], 'image' => 3]]) === null);
check('Myosotis (VM3562) est bien branchée', visite_3d('VM3562') !== null);
finish();
