<?php
declare(strict_types=1);

namespace App;

/** Lecture du fichier .env (hors racine web) puis des variables d'environnement. */
final class Config
{
    private static array $values = [];

    public static function load(string $file): void
    {
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = array_map('trim', explode('=', $line, 2));
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                self::$values[$key] = $value;
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $env = getenv($key);
        if ($env !== false && $env !== '') {
            return $env;
        }
        return self::$values[$key] ?? $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        if ($v === null || $v === '') {
            return $default;
        }
        return in_array(strtolower($v), ['1', 'true', 'yes', 'on', 'oui'], true);
    }

    public static function isProduction(): bool
    {
        return self::get('APP_ENV', 'production') === 'production';
    }

    public static function url(): string
    {
        return rtrim(self::get('APP_URL', 'https://c-claire.fr'), '/');
    }

    public static function secret(): string
    {
        $s = self::get('APP_SECRET', '');
        if (strlen($s) < 32) {
            // Secret dérivé stable si non configuré (à éviter en production).
            $s = hash('sha256', ROOT . php_uname());
        }
        return $s;
    }
}
