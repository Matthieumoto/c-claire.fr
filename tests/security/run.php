<?php
// php tests/security/run.php : lance tous les tests de sécurité.
declare(strict_types=1);

$bad = 0;
foreach (glob(__DIR__ . '/*.php') as $f) {
    if ($f !== '' && (basename($f) === 'run.php' || str_starts_with(basename($f), '_'))) {
        continue;
    }
    echo '== ' . basename($f) . "\n";
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($f), $code);
    $bad += $code === 0 ? 0 : 1;
}
echo $bad === 0 ? "\nTous les tests passent.\n" : "\n$bad script(s) en échec.\n";
exit($bad === 0 ? 0 : 1);
