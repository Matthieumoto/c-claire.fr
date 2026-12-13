<?php
// php bin/blog-check.php : dit pour chaque article s'il est publiable.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$bad = 0;
foreach (glob(CONTENT . '/blog/[!_]*.json') ?: [] as $file) {
    $a = json_read($file, null);
    $errors = is_array($a) ? App\Blog::errors($a) : ['JSON illisible'];
    $state = ($a['publie'] ?? false) === true ? 'publié' : 'brouillon';
    echo basename($file) . " ($state) : " . ($errors ? implode(' ; ', $errors) : 'conforme') . "\n";
    if (is_array($a)) {
        $t = mb_strlen((string) ($a['titre'] ?? ''));
        $d = mb_strlen((string) ($a['description'] ?? ''));
        if ($t > App\Seo::TITLE_MAX) {
            echo "  attention : titre de $t caractères (" . App\Seo::TITLE_MAX . " au plus)\n";
        }
        if ($d < App\Seo::DESC_MIN || $d > App\Seo::DESC_MAX) {
            echo "  attention : description de $d caractères (" . App\Seo::DESC_MIN . ' à ' . App\Seo::DESC_MAX . ")\n";
        }
    }
    $bad += $errors ? 1 : 0;
}
exit($bad ? 1 : 0);
