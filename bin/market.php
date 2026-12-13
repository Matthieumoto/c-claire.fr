<?php
declare(strict_types=1);

/*
 * Mise à jour des chiffres de marché (DVF, DGFiP) — tâche planifiée mensuelle.
 * DVF est republié deux fois par an : ce script récupère les années disponibles,
 * recalcule les agrégats et les écrit dans storage/content/market.json.
 * Même méthode que tools/build_market.py (ventes d'un seul logement, 15 m² minimum,
 * prix au m² entre 150 et 6 000 €). Seuls des agrégats sont publiés, jamais d'adresse.
 *   php bin/market.php [code INSEE …]   (défaut : 10323, Romilly-sur-Seine)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Properties\HttpClient;

$insees = array_values(array_filter(array_slice($argv, 1), fn ($a) => preg_match('/^\d[\dAB]\d{3}$/', $a))) ?: ['10323'];
$names = ['10323' => 'Romilly-sur-Seine'];
foreach (App\Content::get('sector')['communes'] ?? [] as $c) {
    $names[$c['insee']] = $c['nom'];
}

function dvf_stats(array $rows, string $type): ?array
{
    $muts = [];
    foreach ($rows as $r) {
        $muts[$r['id_mutation']][] = $r;
    }
    $ppm = [];
    foreach ($muts as $rs) {
        if ($rs[0]['nature_mutation'] !== 'Vente') {
            continue;
        }
        $dwell = array_values(array_filter($rs, fn ($r) => in_array($r['type_local'], ['Maison', 'Appartement'], true)));
        $locs = array_unique(array_map(fn ($r) => $r['type_local'] . '|' . $r['surface_reelle_bati'], $dwell));
        if (count($locs) !== 1 || explode('|', $locs[0])[0] !== $type) {
            continue;
        }
        $s = (float) $dwell[0]['surface_reelle_bati'];
        $v = (float) $rs[0]['valeur_fonciere'];
        if ($s < 15 || $v < 5000) {
            continue;
        }
        $p = $v / $s;
        if ($p >= 150 && $p <= 6000) {
            $ppm[] = [$p, $v, $s];
        }
    }
    if (count($ppm) < 8) {
        return null;
    }
    $median = function (array $a): float {
        sort($a);
        $n = count($a);
        return $n % 2 ? $a[intdiv($n, 2)] : ($a[$n / 2 - 1] + $a[$n / 2]) / 2;
    };
    // Quartiles (méthode « exclusive », comme statistics.quantiles en Python)
    $quart = function (array $a, float $q): float {
        sort($a);
        $n = count($a);
        $pos = $q * ($n + 1) - 1;
        $lo = (int) max(0, min($n - 1, floor($pos)));
        $hi = (int) max(0, min($n - 1, ceil($pos)));
        return $a[$lo] + ($a[$hi] - $a[$lo]) * ($pos - floor($pos));
    };
    $p = array_column($ppm, 0);
    return [
        'ventes' => count($ppm),
        'medianePrixM2' => (int) round($median($p)),
        'q1PrixM2' => (int) round($quart($p, .25)),
        'q3PrixM2' => (int) round($quart($p, .75)),
        'medianePrix' => (int) round($median(array_column($ppm, 1)), -3),
        'medianeSurface' => (int) round($median(array_column($ppm, 2))),
        '_ppm' => $p,
    ];
}

$out = App\Content::defaults('market');
$out['genere'] = date('Y-m-d');
$updated = 0;
foreach ($insees as $insee) {
    $years = [];
    $last = null;
    for ($y = (int) date('Y') - 6; $y <= (int) date('Y'); $y++) {
        $url = sprintf('https://files.data.gouv.fr/geo-dvf/latest/csv/%d/communes/%s/%s.csv', $y, substr($insee, 0, 2), $insee);
        try {
            [$status, $body] = HttpClient::get($url, [], 60);
        } catch (Throwable $e) {
            continue;
        }
        if ($status !== 200 || !str_starts_with($body, 'id_mutation')) {
            continue;
        }
        $lines = array_map('str_getcsv', preg_split('/\r?\n/', trim($body)));
        $head = array_shift($lines);
        $rows = array_map(fn ($l) => count($l) === count($head) ? array_combine($head, $l) : null, $lines);
        $rows = array_values(array_filter($rows));
        $months = array_unique(array_map(fn ($r) => substr($r['date_mutation'], 0, 7), $rows));
        sort($months);
        $entry = ['periode' => [$months[0], end($months)]];
        foreach (['Maison' => 'maisons', 'Appartement' => 'appartements'] as $type => $key) {
            $st = dvf_stats($rows, $type);
            if ($st) {
                $entry[$key] = array_diff_key($st, ['_ppm' => 1]);
                if ($type === 'Maison' && str_ends_with(end($months), '-12')) {
                    $last = [$y, $st['_ppm']];
                }
            }
        }
        $years[(string) $y] = $entry;
    }
    if (!$years) {
        continue;
    }
    $hist = null;
    if ($last) {
        [$y, $p] = $last;
        $bins = array_fill(0, 25, 0);
        foreach ($p as $v) {
            $bins[(int) min(max(floor(($v - 300) / 100), 0), 24)]++;
        }
        $hist = ['annee' => $y, 'type' => 'maisons', 'de' => 300, 'a' => 2800, 'pas' => 100, 'effectifs' => $bins];
    }
    $out['communes'][$insee] = ['nom' => $names[$insee] ?? $insee, 'annees' => $years, 'histogramme' => $hist];
    $updated++;
}

if ($updated) {
    App\Content::save('market', $out);
    log_line('market', 'chiffres DVF mis à jour', ['communes' => $updated]);
}
if (!in_array('--quiet', $argv, true)) {
    echo $updated ? "Chiffres DVF mis à jour ({$updated} commune(s)).\n" : "Aucune donnée DVF récupérée : chiffres inchangés.\n";
}
