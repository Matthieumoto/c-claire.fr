<?php
declare(strict_types=1);

// Mini-assertions partagées par les tests de sécurité (aucun réseau, aucune vraie base).
require dirname(__DIR__, 2) . '/app/bootstrap.php';

$GLOBALS['fail'] = 0;

function check(string $name, bool $ok): void
{
    echo ($ok ? 'ok    ' : 'ÉCHEC ') . $name . "\n";
    $GLOBALS['fail'] += $ok ? 0 : 1;
}

function finish(): never
{
    exit($GLOBALS['fail'] > 0 ? 1 : 0);
}
