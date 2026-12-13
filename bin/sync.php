<?php
declare(strict_types=1);

/*
 * Synchronisation des biens — à planifier toutes les heures (tâche planifiée Plesk) :
 *   /opt/plesk/php/8.3/bin/php /var/www/vhosts/c-claire.fr/httpdocs/bin/sync.php
 * Options : --quiet (aucune sortie), --images=SECONDES (budget de traitement des photos)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$quiet = in_array('--quiet', $argv, true);
$budget = 120;
foreach ($argv as $a) {
    if (str_starts_with($a, '--images=')) {
        $budget = (int) substr($a, 9);
    }
}

$log = static function (string $m, array $ctx = []) use ($quiet): void {
    log_line('sync', $m, $ctx);
    if (!$quiet) {
        echo date('H:i:s') . '  ' . $m . ($ctx ? ' ' . json_encode($ctx, JSON_UNESCAPED_UNICODE) : '') . PHP_EOL;
    }
};

$result = (new App\Properties\SyncService($log))->run($budget);
if (!$quiet) {
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
}
exit(($result['status'] ?? '') === 'error' ? 1 : 0);
