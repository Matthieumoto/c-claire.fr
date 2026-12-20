<?php
// Exécuté par router-redirect.php : passe une requête réelle par Router::dispatch().
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';

$_SERVER['REQUEST_URI'] = $argv[1];
register_shutdown_function(static function (): void {
    echo "\n@@STATUS=" . http_response_code() . "\n";
});
$router = new App\Router();
$router->get('/{x}', static fn () => print('HANDLER'));
$router->dispatch('GET', parse_url($argv[1], PHP_URL_PATH));
