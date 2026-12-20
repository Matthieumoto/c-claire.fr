<?php
declare(strict_types=1);

namespace App\Leads;

use App\Config;

/**
 * Limitation de débit par adresse IP (stockée uniquement sous forme d'empreinte, 48 h max)
 * et plafond global journalier.
 */
final class RateLimiter
{
    private const DIR = STORAGE . '/ratelimit';

    /** @param array<int,array{0:int,1:int}> $rules liste de [nombre max, fenêtre en secondes] */
    public static function hit(string $bucket, array $rules, bool $record = true): bool
    {
        return self::hitValue($bucket, self::network(client_ip()), $rules, $record);
    }

    /** Limite par valeur arbitraire (ex. adresse e-mail), stockée sous forme d'empreinte. */
    public static function hitValue(string $bucket, string $value, array $rules, bool $record = true): bool
    {
        $key = substr(hash_hmac('sha256', $bucket . '|' . $value, Config::secret()), 0, 24);
        return self::hitKey($bucket . '-' . $key, $rules, $record);
    }

    /** Une adresse IPv6 est regroupée sur son préfixe /64 (les clients en possèdent des milliards). */
    public static function network(string $ip): string
    {
        $bin = @inet_pton($ip);
        if ($bin !== false && strlen($bin) === 16) {
            if (str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) { // IPv4 mappée ::ffff:a.b.c.d
                return (string) inet_ntop(substr($bin, 12));
            }
            return bin2hex(substr($bin, 0, 8)) . '::/64';
        }
        return $ip;
    }

    public static function hitGlobal(string $bucket, int $max, int $window, bool $record = true): bool
    {
        return self::hitKey($bucket . '-global', [[$max, $window]], $record);
    }

    private static function hitKey(string $key, array $rules, bool $record): bool
    {
        $file = self::DIR . '/' . preg_replace('/[^a-z0-9\-]/i', '', $key) . '.json';
        $fh = fopen($file, 'c+');
        if (!$fh) {
            return true;
        }
        flock($fh, LOCK_EX);
        $hits = json_decode((string) stream_get_contents($fh), true) ?: [];
        $now = time();
        $longest = max(array_column($rules, 1));
        $hits = array_values(array_filter($hits, fn ($t) => $t > $now - $longest));
        $allowed = true;
        foreach ($rules as [$max, $window]) {
            if (count(array_filter($hits, fn ($t) => $t > $now - $window)) >= $max) {
                $allowed = false;
            }
        }
        if ($allowed && $record) {
            $hits[] = $now;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($hits));
        flock($fh, LOCK_UN);
        fclose($fh);
        return $allowed;
    }

    public static function purge(int $olderThan = 172800): int
    {
        $n = 0;
        foreach (glob(self::DIR . '/*.json') ?: [] as $f) {
            if (filemtime($f) < time() - $olderThan) {
                @unlink($f);
                $n++;
            }
        }
        return $n;
    }
}
