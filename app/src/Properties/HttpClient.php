<?php
declare(strict_types=1);

namespace App\Properties;

use App\Config;

final class HttpClient
{
    public static function get(string $url, array $headers = [], int $timeout = 25): array
    {
        $ua = Config::get('SYNC_USER_AGENT', 'C-Claire-Sync/1.0 (+' . Config::url() . ')');
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT => $ua,
                CURLOPT_ENCODING => '',
                CURLOPT_HTTPHEADER => $headers,
            ]);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body === false) {
                throw new \RuntimeException('HTTP : ' . $err . ' (' . $url . ')');
            }
            return [$status, (string) $body];
        }
        $ctx = stream_context_create(['http' => [
            'timeout' => $timeout, 'user_agent' => $ua, 'ignore_errors' => true,
            'header' => implode("\r\n", $headers),
        ]]);
        $body = @file_get_contents($url, false, $ctx);
        $status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
                $status = (int) $m[1];
            }
        }
        if ($body === false) {
            throw new \RuntimeException('HTTP : échec ' . $url);
        }
        return [$status, $body];
    }

    /** Adresse routable publiquement : ni privée, ni loopback, ni link-local, ni réservée. */
    public static function isPublicAddress(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }
        if (strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            $bin = substr($bin, 12); // IPv4 mappée : on juge l'IPv4
            $ip = (string) inet_ntop($bin);
        }
        if (strlen($bin) === 16) {
            $b0 = ord($bin[0]);
            $b1 = ord($bin[1]);
            if (str_starts_with($bin, str_repeat("\0", 12))                  // ::/96 (dont ::1)
                || str_starts_with($bin, "\x00\x64\xff\x9b")                 // NAT64
                || ($b0 & 0xfe) === 0xfc                                      // fc00::/7
                || ($b0 === 0xfe && ($b1 & 0xc0) === 0x80)) {                 // fe80::/10
                return false;
            }
        } elseif (ord($bin[0]) === 100 && (ord($bin[1]) & 0xc0) === 64) {      // 100.64.0.0/10
            return false;
        }
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * Cible d'un téléchargement : null si l'URL n'est pas https ou si une adresse résolue n'est pas publique.
     *
     * @param ?callable(string):array<int,string> $resolver
     * @return ?array{host:string,port:int,ips:array<int,string>}
     */
    public static function publicTarget(string $url, ?callable $resolver = null): ?array
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host']) || isset($parts['user'])) {
            return null;
        }
        $host = trim((string) $parts['host'], '[]');
        $resolver ??= static function (string $h): array {
            if (filter_var($h, FILTER_VALIDATE_IP)) {
                return [$h];
            }
            $ips = (array) (gethostbynamel($h) ?: []);
            foreach (@dns_get_record($h, DNS_AAAA) ?: [] as $r) {
                $ips[] = (string) ($r['ipv6'] ?? '');
            }
            return array_values(array_filter($ips));
        };
        $ips = $resolver($host);
        if ($ips === []) {
            return null;
        }
        foreach ($ips as $ip) {
            if (!self::isPublicAddress($ip)) {
                return null;
            }
        }
        return ['host' => $host, 'port' => (int) ($parts['port'] ?? 443), 'ips' => $ips];
    }

    /** Télécharge une image : https uniquement, adresses publiques uniquement (adresse figée), sans redirection. */
    public static function download(string $url, string $dest, int $timeout = 40): bool
    {
        $target = self::publicTarget($url);
        if ($target === null || !function_exists('curl_init')) {
            return false;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [$target['host'] . ':' . $target['port'] . ':' . $target['ips'][0]],
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => Config::get('SYNC_USER_AGENT', 'C-Claire-Sync/1.0 (+' . Config::url() . ')'),
            CURLOPT_ENCODING => '',
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($body === false || $status !== 200 || strlen((string) $body) < 500) {
            return false;
        }
        file_put_contents($dest, $body);
        return true;
    }
}
