<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Admin\Admin;
use App\Pages;
use App\Router;

$r = new Router();

$r->get('/', fn () => Pages::home());
$r->get('/biens', fn () => Pages::biens());
$r->get('/biens/{slug}', fn ($p) => Pages::bien($p['slug']));
$r->get('/estimation', fn () => Pages::estimation());
$r->get('/claire', fn () => Pages::claire());
$r->get('/secteur', fn () => Pages::secteur());
$r->get('/immobilier/{slug}', fn ($p) => Pages::commune($p['slug']));
$r->get('/blog', fn () => Pages::blog());
$r->get('/blog/{slug}', fn ($p) => Pages::article($p['slug']));
$r->get('/contact', fn () => Pages::contact());
$r->post('/contact', fn () => Pages::submitLead());
$r->get('/merci', fn () => Pages::merci());
$r->get('/mentions-legales', fn () => Pages::legal('mentions-legales'));
$r->get('/confidentialite', fn () => Pages::legal('confidentialite'));
$r->get('/cookies', fn () => Pages::legal('cookies'));
$r->get('/sitemap.xml', fn () => Pages::sitemap());
$r->get('/robots.txt', fn () => Pages::robots());

$r->get('/api/jeton', fn () => Pages::token());
$r->post('/api/demande', fn () => Pages::submitLead());

$r->get('/admin', fn () => Admin::dashboard());
$r->get('/admin/connexion', fn () => Admin::loginForm());
$r->post('/admin/connexion', fn () => Admin::login());
$r->post('/admin/deconnexion', fn () => Admin::logout());
$r->get('/admin/contenu/{section}', fn ($p) => Admin::editForm($p['section']));
$r->post('/admin/contenu/{section}', fn ($p) => Admin::save($p['section']));
$r->get('/admin/demandes', fn () => Admin::leads());
$r->get('/admin/demandes/{id}', fn ($p) => Admin::lead($p['id']));
$r->post('/admin/demandes/{id}', fn ($p) => Admin::leadAction($p['id']));
$r->post('/admin/synchro', fn () => Admin::sync());
$r->get('/admin/photos', fn () => Admin::photos());
$r->post('/admin/photos', fn () => Admin::uploadPhoto());

try {
    $r->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
} catch (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if (App\Config::get('APP_ENV') === 'development') {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        readfile(PUBLIC_DIR . '/500.html');
    }
}
