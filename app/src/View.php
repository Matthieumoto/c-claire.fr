<?php
declare(strict_types=1);

namespace App;

/** Gabarits PHP natifs : une page + un layout + des partials. */
final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layout'): string
    {
        $content = self::partial($template, $data);
        if ($layout === '') {
            return $content;
        }
        return self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $template, array $data = []): string
    {
        $__file = APP . '/templates/' . $template . '.php';
        if (!is_file($__file)) {
            throw new \RuntimeException('Gabarit introuvable : ' . $template);
        }
        // Les variables internes sont préfixées « __ » pour qu'aucune variable de gabarit
        // (y compris « data » ou « template ») ne soit masquée par EXTR_SKIP.
        $__vars = $data;
        unset($data, $template);
        extract($__vars, EXTR_SKIP);
        unset($__vars);
        ob_start();
        try {
            include $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function page(string $template, array $data = [], int $status = 200): never
    {
        $html = self::render($template, $data + ['site' => Content::site()]);
        Http::htmlHeaders($status, (bool) ($data['seo']['noindex'] ?? false));
        echo $html;
        exit;
    }
}
