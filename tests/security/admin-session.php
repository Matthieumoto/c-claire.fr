<?php
// php tests/security/admin-session.php : session admin liée au hash du mot de passe, durée absolue.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Admin\Admin;

$hash = password_hash('un mot de passe de test', PASSWORD_DEFAULT);
$now = 1_800_000_000;
$session = ['auth' => true, 'login' => $now - 60, 'seen' => $now - 30, 'bind' => Admin::fingerprint($hash)];

check('session valide acceptée', Admin::sessionValid($session, $hash, $now));
check('session refusée après changement du hash', !Admin::sessionValid($session, password_hash('autre', PASSWORD_DEFAULT), $now));
check('session sans empreinte refusée (ancienne session)', !Admin::sessionValid(['auth' => true, 'seen' => $now] , $hash, $now));
check('session refusée si inactive plus de 2 h', !Admin::sessionValid(['seen' => $now - 7201] + $session, $hash, $now));
check('session refusée au-delà de 12 h même active', !Admin::sessionValid(['login' => $now - 43201, 'seen' => $now - 5] + $session, $hash, $now));
check('session refusée si hash vide', !Admin::sessionValid($session, '', $now));
check('session non authentifiée refusée', !Admin::sessionValid(['auth' => false] + $session, $hash, $now));
finish();
