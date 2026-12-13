<?php
declare(strict_types=1);

namespace App\Properties;

use App\Config;

/** Lecture du cache local des biens (aucun appel réseau). */
final class PropertyRepository
{
    private static ?array $items = null;
    private static array $meta = [];

    private static function load(): array
    {
        if (self::$items === null) {
            $index = json_read(SyncService::INDEX, ['meta' => [], 'items' => []]);
            self::$meta = $index['meta'] ?? [];
            // Garde-fou : un cache produit en développement n'est jamais affiché en production.
            if (Config::isProduction() && (self::$meta['env'] ?? 'production') !== 'production') {
                self::$items = [];
            } else {
                self::$items = $index['items'] ?? [];
            }
        }
        return self::$items;
    }

    public static function meta(): array
    {
        self::load();
        return self::$meta;
    }

    /** @return Property[] biens en vente, du plus récent au plus ancien */
    public static function active(): array
    {
        $out = [];
        foreach (self::load() as $p) {
            if ($p['active'] ?? false) {
                $out[] = new Property($p);
            }
        }
        usort($out, fn (Property $a, Property $b) => ($b->d['publishedAt'] ?? $b->d['createdAt'] ?? 0) <=> ($a->d['publishedAt'] ?? $a->d['createdAt'] ?? 0));
        return $out;
    }

    public static function hasAny(): bool
    {
        return count(self::active()) > 0;
    }

    public static function find(string $ref): ?Property
    {
        foreach (self::load() as $r => $p) {
            if (strcasecmp((string) $r, $ref) === 0) {
                return new Property($p);
            }
        }
        return null;
    }

    /** Sélection pour l'accueil : nouveautés d'abord, puis les plus récents. */
    public static function featured(int $n = 3): array
    {
        $all = self::active();
        usort($all, function (Property $a, Property $b) {
            $na = in_array('Nouveauté', $a->badges(), true) ? 1 : 0;
            $nb = in_array('Nouveauté', $b->badges(), true) ? 1 : 0;
            return [$nb, $b->d['publishedAt'] ?? 0] <=> [$na, $a->d['publishedAt'] ?? 0];
        });
        return array_slice($all, 0, $n);
    }

    public static function byCity(string $city, ?string $exceptRef = null, int $limit = 99): array
    {
        $out = array_values(array_filter(self::active(), fn (Property $p) => strcasecmp($p->city(), $city) === 0 && $p->ref() !== $exceptRef));
        return array_slice($out, 0, $limit);
    }

    /** @return array<string,int> nombre de biens par commune */
    public static function countByCity(): array
    {
        $out = [];
        foreach (self::active() as $p) {
            $out[$p->city()] = ($out[$p->city()] ?? 0) + 1;
        }
        arsort($out);
        return $out;
    }

    public static function stats(): array
    {
        $all = self::active();
        return [
            'total' => count($all),
            'visites' => count(array_filter($all, fn (Property $p) => !empty($p->d['virtualTour']))),
            'videos' => count(array_filter($all, fn (Property $p) => !empty($p->d['video']))),
        ];
    }

    /** Filtrage côté serveur (fonctionne sans JavaScript). */
    public static function filter(array $q): array
    {
        $all = self::active();
        $type = $q['type'] ?? '';
        $city = $q['commune'] ?? '';
        $budget = (int) ($q['budget'] ?? 0);
        $surface = (int) ($q['surface'] ?? 0);
        $ch = (int) ($q['chambres'] ?? 0);
        $out = array_filter($all, function (Property $p) use ($type, $city, $budget, $surface, $ch) {
            return ($type === '' || $p->d['type'] === $type)
                && ($city === '' || slugify($p->city()) === $city)
                && ($budget === 0 || ($p->d['price'] ?? PHP_INT_MAX) <= $budget)
                && ($surface === 0 || ($p->d['surface'] ?? 0) >= $surface)
                && ($ch === 0 || ($p->d['bedrooms'] ?? 0) >= $ch);
        });
        $sort = $q['tri'] ?? 'recent';
        usort($out, match ($sort) {
            'prix-asc' => fn ($a, $b) => ($a->d['price'] ?? 0) <=> ($b->d['price'] ?? 0),
            'prix-desc' => fn ($a, $b) => ($b->d['price'] ?? 0) <=> ($a->d['price'] ?? 0),
            'surface' => fn ($a, $b) => ($b->d['surface'] ?? 0) <=> ($a->d['surface'] ?? 0),
            default => fn ($a, $b) => ($b->d['publishedAt'] ?? 0) <=> ($a->d['publishedAt'] ?? 0),
        });
        return array_values($out);
    }

    public static function types(): array
    {
        $labels = ['maison' => 'Maisons', 'appartement' => 'Appartements', 'terrain' => 'Terrains', 'local' => 'Locaux professionnels', 'immeuble' => 'Immeubles', 'stationnement' => 'Stationnements', 'fonds' => 'Fonds de commerce', 'autre' => 'Autres'];
        $out = [];
        foreach (self::active() as $p) {
            $out[$p->d['type']] = $labels[$p->d['type']] ?? ucfirst($p->d['type']);
        }
        return $out;
    }
}
