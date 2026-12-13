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
    $bad += $errors ? 1 : 0;
}
exit($bad ? 1 : 0);
