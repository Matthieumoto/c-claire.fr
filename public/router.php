<?php
// Routeur du serveur PHP intégré (développement uniquement) :
//   php -S localhost:8080 -t public public/router.php
// Il reproduit la compression et les en-têtes de l'Apache de production pour des mesures réalistes.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$gzip = str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    $types = ['avif' => 'image/avif', 'webp' => 'image/webp', 'woff2' => 'font/woff2', 'svg' => 'image/svg+xml', 'bin' => 'application/octet-stream', 'webmanifest' => 'application/manifest+json', 'json' => 'application/json', 'js' => 'text/javascript', 'css' => 'text/css', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'ico' => 'image/x-icon', 'mp4' => 'video/mp4', 'webm' => 'video/webm'];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!isset($types[$ext]) || $ext === 'php') {
        return false;
    }
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: ' . (isset($_GET['v']) ? 'public, max-age=31536000, immutable' : 'no-cache'));
    $body = (string) file_get_contents($file);
    if ($gzip && in_array($ext, ['svg', 'bin', 'json', 'js', 'css', 'webmanifest'], true)) {
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
        $body = gzencode($body, 6);
    }
    header('Content-Length: ' . strlen($body));
    echo $body;
    return true;
}
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'sha256-PtdI6/36DhPdMEgjNWV5ExIEqFovVcjUHPeOyApfBhs='; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://img.netty.immo https://img.netty.fr https://i.ytimg.com; font-src 'self'; connect-src 'self'; frame-src https://www.youtube-nocookie.com https://tour.giraffe360.com; form-action 'self'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
if ($gzip) {
    ob_start('ob_gzhandler');
}
require __DIR__ . '/index.php';
