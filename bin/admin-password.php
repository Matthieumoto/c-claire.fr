<?php
declare(strict_types=1);

// Génère l'empreinte du mot de passe de l'espace /admin à copier dans .env.
// Usage : php bin/admin-password.php        (le mot de passe est demandé)
if (PHP_SAPI !== 'cli') {
    exit;
}
fwrite(STDOUT, "Mot de passe (12 caractères minimum) : ");
if (stripos(PHP_OS, 'WIN') !== 0) {
    shell_exec('stty -echo');
}
$pw = trim((string) fgets(STDIN));
if (stripos(PHP_OS, 'WIN') !== 0) {
    shell_exec('stty echo');
}
fwrite(STDOUT, PHP_EOL);
if (mb_strlen($pw) < 12) {
    fwrite(STDERR, "Trop court : 12 caractères minimum." . PHP_EOL);
    exit(1);
}
echo 'ADMIN_PASSWORD_HASH=' . password_hash($pw, PASSWORD_DEFAULT) . PHP_EOL;
