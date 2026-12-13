<?php
declare(strict_types=1);

namespace App;

final class Http
{
    public static function redirect(string $to, int $status = 302): never
    {
        header('Location: ' . $to, true, $status);
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        return str_contains($accept, 'application/json') || str_contains($type, 'application/json');
    }

    /** Corps de requête JSON ou formulaire classique. */
    public static function input(): array
    {
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($type, 'application/json')) {
            $raw = file_get_contents('php://input', false, null, 0, 65536);
            $data = json_decode((string) $raw, true);
            return is_array($data) ? $data : [];
        }
        return $_POST;
    }

    /** Vérifie que la requête vient bien du site (protection CSRF complémentaire). */
    public static function sameOrigin(): bool
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin === '') {
            $ref = $_SERVER['HTTP_REFERER'] ?? '';
            if ($ref === '') {
                return true; // certains navigateurs/proxys n'envoient rien : le jeton signé reste exigé
            }
            $origin = (string) parse_url($ref, PHP_URL_SCHEME) . '://' . (string) parse_url($ref, PHP_URL_HOST)
                . (parse_url($ref, PHP_URL_PORT) ? ':' . parse_url($ref, PHP_URL_PORT) : '');
        }
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : '') === $host;
    }

    public static function htmlHeaders(int $status = 200, bool $noindex = false): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache');
        if ($noindex) {
            header('X-Robots-Tag: noindex, nofollow');
        }
    }
}
