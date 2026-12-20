<?php
// php tests/security/diagnostic-password.php : le mot de passe ne se passe pas en argument.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

$script = dirname(__DIR__, 2) . '/bin/diagnostic.php';
$run = function (array $args, string $stdin = '', array $env = []) use ($script): string {
    $p = proc_open([PHP_BINARY, $script, ...$args], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env + ['PATH' => (string) getenv('PATH')]);
    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    proc_close($p);
    return (string) $out;
};

$out = $run(['secret-en-argument']);
check('argument refusé', str_contains($out, 'argument refusé') && !str_contains($out, 'mot de passe testé'));
check('mot de passe en argument jamais affiché', !str_contains($out, 'secret-en-argument'));
$out = $run(['--mdp'], "mot-de-passe-stdin\n");
check('--mdp lit l\'entrée standard', str_contains($out, 'mot de passe testé') && !str_contains($out, 'mot-de-passe-stdin'));
$out = $run([], '', ['DIAG_PASSWORD' => 'mot-de-passe-env']);
check('DIAG_PASSWORD lu depuis l\'environnement', str_contains($out, 'mot de passe testé') && !str_contains($out, 'mot-de-passe-env'));
finish();
