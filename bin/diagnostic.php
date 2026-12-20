<?php
declare(strict_types=1);

/*
 * Diagnostic de l'installation (ne révèle aucun secret).
 *   php bin/diagnostic.php            : vérifie la configuration
 *   php bin/diagnostic.php --mdp      : teste en plus le mot de passe admin (demandé sur l'entrée standard)
 *   DIAG_PASSWORD=… php bin/diagnostic.php : idem, via la variable d'environnement
 * Le mot de passe n'est jamais accepté en argument (visible dans la liste des processus).
 * À lancer en SSH ou via une tâche planifiée Plesk « Exécuter un script PHP ».
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Config;

$ok = fn (bool $v) => $v ? '[OK]     ' : '[PROBLÈME]';
echo "PHP " . PHP_VERSION . PHP_EOL;
echo $ok(is_file(ROOT . '/.env')) . ' fichier .env trouvé dans : ' . ROOT . PHP_EOL;
echo '           APP_ENV = ' . Config::get('APP_ENV', '(absent)') . ' · APP_URL = ' . Config::get('APP_URL', '(absent)') . PHP_EOL;
$hash = (string) Config::get('ADMIN_PASSWORD_HASH', '');
echo $ok(strlen($hash) === 60 && str_starts_with($hash, '$2y$')) . ' hash admin : ' . strlen($hash) . ' caractères (attendu : 60, commence par $2y$)' . PHP_EOL;
$args = array_slice($argv, 1);
$testPw = getenv('DIAG_PASSWORD');
if ($testPw === false && in_array('--mdp', $args, true)) {
    $tty = function_exists('posix_isatty') && posix_isatty(STDIN);
    if ($tty) {
        echo 'Mot de passe admin : ';
        shell_exec('stty -echo');
    }
    $testPw = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
}
if ($testPw !== false) {
    $match = password_verify($testPw, $hash);
    echo $ok($match) . ' mot de passe testé : ' . ($match ? 'correspond' : 'ne correspond PAS à ce hash') . PHP_EOL;
} elseif (array_diff($args, ['--mdp'])) {
    echo '[IGNORÉ]    argument refusé : le mot de passe ne se passe plus en argument (voir --mdp)' . PHP_EOL;
}
echo $ok(strlen((string) Config::get('APP_SECRET', '')) >= 32) . ' APP_SECRET renseigné' . PHP_EOL;
foreach (['storage', 'storage/cache', 'storage/properties', 'storage/leads', 'storage/content', 'public/media'] as $d) {
    $p = ROOT . '/' . $d;
    echo $ok(is_dir($p) && is_writable($p)) . " dossier $d accessible en écriture" . PHP_EOL;
}
foreach (['gd' => 'images WebP/AVIF', 'curl' => 'lecture de Joya', 'mbstring' => 'textes', 'fileinfo' => 'envoi de photos', 'openssl' => 'e-mails sécurisés'] as $ext => $why) {
    echo $ok(extension_loaded($ext)) . " extension $ext ($why)" . PHP_EOL;
}
echo $ok(function_exists('imagewebp')) . ' WebP disponible ; AVIF : ' . (function_exists('imageavif') ? 'oui' : 'non (WebP utilisé)') . PHP_EOL;

echo PHP_EOL . 'E-mails : transport = ' . Config::get('MAIL_TRANSPORT', 'log') . PHP_EOL;
if (Config::get('MAIL_TRANSPORT') === 'smtp') {
    foreach (['SMTP_HOST', 'SMTP_USER', 'SMTP_PASSWORD', 'MAIL_FROM', 'MAIL_TO'] as $k) {
        echo $ok(Config::get($k, '') !== '') . " $k renseigné" . PHP_EOL;
    }
}

echo PHP_EOL . 'Biens : source = ' . Config::get('PROPERTY_SOURCE', 'none') . PHP_EOL;
$state = App\Properties\SyncService::state();
echo '           dernier passage : ' . (isset($state['lastRunAt']) ? date('d/m/Y H:i', $state['lastRunAt']) : 'JAMAIS (la tâche planifiée n\'a pas tourné)') . PHP_EOL;
echo '           statut : ' . ($state['status'] ?? '—') . (!empty($state['error']) ? ' — ' . $state['error'] : '') . PHP_EOL;
echo '           biens en cache : ' . count(App\Properties\PropertyRepository::active()) . PHP_EOL;
if (Config::get('PROPERTY_SOURCE') === 'netty_public' && trim((string) Config::get('JOYA_AUTHORIZATION', '')) === '') {
    echo "[PROBLÈME] JOYA_AUTHORIZATION est vide : la source est verrouillée en production." . PHP_EOL;
}
