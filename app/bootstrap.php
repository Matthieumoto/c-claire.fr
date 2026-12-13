<?php
declare(strict_types=1);

/*
 * Point d'entrée commun (web, cron, admin).
 * Aucune dépendance Composer : autoload maison pour le namespace App\.
 */

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('CONTENT', ROOT . '/content');
define('PUBLIC_DIR', ROOT . '/public');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
    if (str_starts_with($class, 'PHPMailer\\PHPMailer\\')) {
        $file = ROOT . '/vendor/phpmailer/' . substr($class, 20) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require APP . '/src/helpers.php';

App\Config::load(ROOT . '/.env');

date_default_timezone_set('Europe/Paris');
mb_internal_encoding('UTF-8');

$debug = App\Config::get('APP_ENV') === 'development';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/php-' . date('Y-m') . '.log');
error_reporting(E_ALL);

foreach (['logs', 'properties', 'leads', 'consents', 'ratelimit', 'content', 'cache'] as $dir) {
    if (!is_dir(STORAGE . '/' . $dir)) {
        @mkdir(STORAGE . '/' . $dir, 0775, true);
    }
}
