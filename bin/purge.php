<?php
declare(strict_types=1);

/*
 * Tâche quotidienne (Plesk, 1 fois par jour) :
 *  - supprime les copies de demandes de plus de LEAD_RETENTION_DAYS jours (défaut 183)
 *  - supprime les preuves de consentement de plus de 3 ans
 *  - vide les compteurs anti-abus de plus de 48 h, sessions et fichiers temporaires
 *  - retente l'envoi des e-mails restés en échec (5 essais maximum)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Config;
use App\Leads\LeadService;
use App\Leads\RateLimiter;

$days = max(30, (int) Config::get('LEAD_RETENTION_DAYS', '183'));
$now = time();
$stats = ['demandes_supprimees' => 0, 'consentements_supprimes' => 0, 'renvois' => 0, 'compteurs' => 0, 'temporaires' => 0];

foreach (LeadService::all() as $lead) {
    $age = $now - strtotime($lead['createdAt']);
    if ($age > $days * 86400) {
        LeadService::delete($lead['id']);
        $stats['demandes_supprimees']++;
        continue;
    }
    $mail = $lead['mail'] ?? [];
    $failed = in_array($mail['claire'] ?? '', ['pending', 'error'], true) || in_array($mail['ack'] ?? '', ['pending', 'error'], true);
    if ($failed && ($mail['attempts'] ?? 0) < 5 && $age > 600) {
        (new LeadService())->deliver($lead);
        $stats['renvois']++;
    }
}

foreach (glob(LeadService::CONSENTS . '/*.jsonl') ?: [] as $f) {
    if ((int) basename($f, '.jsonl') < (int) date('Y') - 3) {
        unlink($f);
        $stats['consentements_supprimes']++;
    }
}

$stats['compteurs'] = RateLimiter::purge();
foreach (glob(STORAGE . '/cache/*') ?: [] as $f) {
    if (is_file($f) && filemtime($f) < $now - 86400) {
        unlink($f);
        $stats['temporaires']++;
    }
}
foreach (glob(STORAGE . '/logs/*.log') ?: [] as $f) {
    if (filemtime($f) < $now - 365 * 86400) {
        unlink($f);
    }
}

log_line('purge', 'terminé', $stats);
if (!in_array('--quiet', $argv, true)) {
    echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
