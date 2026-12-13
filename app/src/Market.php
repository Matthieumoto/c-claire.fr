<?php
declare(strict_types=1);

namespace App;

/** Agrégats DVF (content/market.json, produit par tools/build_market.py). */
final class Market
{
    public static function data(): array
    {
        return Content::get('market');
    }

    public static function commune(string $insee = '10323'): ?array
    {
        return self::data()['communes'][$insee] ?? null;
    }

    /** Dernière année complète disponible pour un type (maisons|appartements). */
    public static function latest(string $insee = '10323', string $type = 'maisons'): ?array
    {
        $c = self::commune($insee);
        if (!$c) {
            return null;
        }
        $years = $c['annees'];
        krsort($years);
        foreach ($years as $y => $e) {
            if (isset($e[$type]) && str_ends_with($e['periode'][1], '-12')) {
                return ['annee' => (int) $y] + $e[$type];
            }
        }
        return null;
    }

    public static function source(): string
    {
        return (string) (self::data()['source'] ?? 'DVF (DGFiP)');
    }
}
