<?php
declare(strict_types=1);

namespace App;

final class Router
{
    /** @var array<int, array{0:string,1:string,2:callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->routes[] = ['GET', $pattern, $handler];
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->routes[] = ['POST', $pattern, $handler];
    }

    /** Refuse les chemins qu'un navigateur pourrait lire comme une autre origine (\\, //, caractères de contrôle). */
    public static function isSafePath(string $decoded): bool
    {
        return !preg_match('#[\\\\\x00-\x1f\x7f]#', $decoded) && !str_starts_with($decoded, '//');
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim(rawurldecode($path), '/');
        if (!self::isSafePath($path)) {
            Pages::notFound();
            return;
        }
        // Les URL avec slash final redirigent vers la forme canonique.
        if ($path !== '/' && str_ends_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/')) {
            $qs = $_SERVER['QUERY_STRING'] ?? '';
            Http::redirect($path . ($qs !== '' ? '?' . $qs : ''), 301);
        }
        $allowed = false;
        foreach ($this->routes as [$m, $pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
            if (preg_match($regex, $path, $match)) {
                if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) {
                    $allowed = true;
                    continue;
                }
                $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler($params);
                return;
            }
        }
        if ($allowed) {
            http_response_code(405);
            echo 'Méthode non autorisée';
            return;
        }
        Pages::notFound();
    }
}
