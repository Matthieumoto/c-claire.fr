<?php
declare(strict_types=1);

namespace App;

/**
 * Contenus éditables.
 * - content/*.json      : valeurs par défaut livrées avec le site (versionnées)
 * - storage/content/*.json : modifications faites par Claire dans l'admin (jamais écrasées au déploiement)
 */
final class Content
{
    private static array $cache = [];

    public static function get(string $name): array
    {
        if (!isset(self::$cache[$name])) {
            $defaults = json_read(CONTENT . '/' . $name . '.json', []);
            $overrides = json_read(STORAGE . '/content/' . $name . '.json', []);
            self::$cache[$name] = self::merge($defaults, $overrides);
        }
        return self::$cache[$name];
    }

    public static function save(string $name, array $data): void
    {
        json_write(STORAGE . '/content/' . $name . '.json', $data);
        unset(self::$cache[$name]);
    }

    public static function defaults(string $name): array
    {
        return json_read(CONTENT . '/' . $name . '.json', []);
    }

    public static function site(): array
    {
        return self::get('site');
    }

    /** Fusion récursive : les tableaux associatifs fusionnent, les listes sont remplacées. */
    private static function merge(array $base, array $over): array
    {
        foreach ($over as $k => $v) {
            if (is_array($v) && isset($base[$k]) && is_array($base[$k]) && !array_is_list($v) && !array_is_list($base[$k])) {
                $base[$k] = self::merge($base[$k], $v);
            } else {
                $base[$k] = $v;
            }
        }
        return $base;
    }

    /** Remplace {cle} dans un texte éditable par des valeurs calculées. */
    public static function fill(string $text, array $vars): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($vars[$m[1]] ?? $m[0]), $text);
    }

    /** Années d'expérience calculées depuis l'année de début. */
    public static function annees(): int
    {
        $depuis = (int) (self::site()['identite']['depuis'] ?? 2002);
        return (int) date('Y') - $depuis;
    }
}
