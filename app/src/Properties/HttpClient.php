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

    public static function download(string $url, string $dest, int $timeout = 40): bool
    {
        [$status, $body] = self::get($url, [], $timeout);
        if ($status !== 200 || strlen($body) < 500) {
            return false;
        }
        file_put_contents($dest, $body);
        return true;
    }
}
