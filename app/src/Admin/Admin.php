<?php
declare(strict_types=1);

namespace App\Admin;

use App\Config;
use App\Content;
use App\Http;
use App\Leads\LeadService;
use App\Leads\RateLimiter;
use App\Properties\PropertyRepository;
use App\Properties\SyncService;
use App\View;

/**
 * Espace d'édition de Claire (/admin). Un seul compte, mot de passe haché dans .env.
 * Session limitée au chemin /admin, cookie HttpOnly + SameSite=Strict, jeton CSRF.
 */
final class Admin
{
    private const IDLE = 7200;
    private const SLOWDOWN = 3; // secondes d'attente par échec quand le plafond global est atteint
    private const LIFETIME = 43200; // durée absolue d'une session : 12 h

    // ── session & sécurité ──────────────────────────────────────────────────
    private static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('cc_admin');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/admin', 'httponly' => true, 'samesite' => 'Strict',
            'secure' => (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        ]);
        session_save_path(STORAGE . '/cache');
        session_start();
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }

    private static function requireAuth(): void
    {
        self::start();
        $ok = self::sessionValid($_SESSION, (string) Config::get('ADMIN_PASSWORD_HASH', ''), time());
        if (!$ok) {
            $_SESSION = [];
            Http::redirect('/admin/connexion');
        }
        $_SESSION['seen'] = time();
    }

    /** Empreinte du mot de passe courant : changer le mot de passe invalide les sessions ouvertes. */
    public static function fingerprint(string $hash): string
    {
        return hash_hmac('sha256', 'admin-session', $hash);
    }

    /** @param array<string,mixed> $session */
    public static function sessionValid(array $session, string $hash, int $now): bool
    {
        return !empty($session['auth'])
            && $hash !== ''
            && hash_equals(self::fingerprint($hash), (string) ($session['bind'] ?? ''))
            && ($now - (int) ($session['seen'] ?? 0)) < self::IDLE
            && ($now - (int) ($session['login'] ?? 0)) < self::LIFETIME;
    }

    private static function csrf(): string
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }

    private static function checkCsrf(): void
    {
        if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['_csrf'] ?? '')) || !Http::sameOrigin()) {
            http_response_code(400);
            exit('Jeton de sécurité invalide. Rechargez la page.');
        }
    }

    private static function render(string $tpl, array $data = [], int $status = 200): never
    {
        $data += ['csrf' => self::csrf(), 'flash' => $_SESSION['flash'] ?? null, 'nav' => $tpl];
        unset($_SESSION['flash']);
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo View::render('admin/' . $tpl, $data, 'admin/layout');
        exit;
    }

    private static function flash(string $msg, string $type = 'ok'): void
    {
        $_SESSION['flash'] = [$type, $msg];
    }

    // ── connexion ───────────────────────────────────────────────────────────
    public static function loginForm(?string $error = null): never
    {
        self::start();
        if (self::sessionValid($_SESSION, (string) Config::get('ADMIN_PASSWORD_HASH', ''), time())) {
            Http::redirect('/admin');
        }
        $_SESSION = [];
        self::render('login', ['error' => $error, 'configured' => (bool) Config::get('ADMIN_PASSWORD_HASH')], $error ? 401 : 200);
    }

    public static function login(): never
    {
        self::start();
        self::checkCsrf();
        if (!RateLimiter::hit('login', [[5, 900], [20, 86400]])) {
            self::loginForm('Trop de tentatives depuis cette connexion. Réessayez dans 15 minutes.');
        }
        // Plafond global d'échecs : il ralentit seulement les essais (le bon mot de passe passe toujours),
        // pour qu'un attaquant ne puisse pas verrouiller l'accès de Claire.
        $slowed = !RateLimiter::hitGlobal('login-fail', 30, 3600, false);
        $hash = (string) Config::get('ADMIN_PASSWORD_HASH', '');
        if ($hash === '' || !password_verify((string) ($_POST['motdepasse'] ?? ''), $hash)) {
            RateLimiter::hitGlobal('login-fail', 30, 3600);
            $slowed ? sleep(self::SLOWDOWN) : usleep(400000);
            self::loginForm('Mot de passe incorrect.');
        }
        session_regenerate_id(true);
        $_SESSION['auth'] = true;
        $_SESSION['seen'] = $_SESSION['login'] = time();
        $_SESSION['bind'] = self::fingerprint($hash);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        Http::redirect('/admin', 303);
    }

    public static function logout(): never
    {
        self::start();
        self::checkCsrf();
        $_SESSION = [];
        session_destroy();
        setcookie('cc_admin', '', ['expires' => time() - 3600, 'path' => '/admin']);
        Http::redirect('/admin/connexion', 303);
    }

    // ── tableau de bord ─────────────────────────────────────────────────────
    public static function dashboard(): never
    {
        self::requireAuth();
        $legal = Content::site()['legal'];
        $labels = [];
        foreach (Schema::get('legal')['fields'] as [$k, $label]) {
            if (trim((string) ($legal[$k] ?? '')) === '') {
                $labels[] = $label;
            }
        }
        self::render('dashboard', [
            'state' => SyncService::state(),
            'source' => Config::get('PROPERTY_SOURCE', 'none'),
            'count' => count(PropertyRepository::active()),
            'leads' => array_slice(LeadService::all(), 0, 6),
            'missing' => $labels,
            'testimonials' => count(Content::get('temoignages')),
        ]);
    }

    // ── contenus ────────────────────────────────────────────────────────────
    private static function load(array $section): array
    {
        $data = Content::get($section['file']);
        return $section['path'] === '' ? $data : (self::getPath($data, $section['path']) ?? []);
    }

    public static function editForm(string $key): never
    {
        self::requireAuth();
        $section = Schema::get($key) ?? Http::redirect('/admin');
        self::render('form', ['key' => $key, 'section' => $section, 'data' => self::load($section), 'sections' => Schema::sections()]);
    }

    public static function save(string $key): never
    {
        self::requireAuth();
        self::checkCsrf();
        $section = Schema::get($key) ?? Http::redirect('/admin');
        $post = $_POST['f'] ?? [];
        $current = self::load($section);
        $values = [];
        foreach ($section['fields'] as $field) {
            [$k, , $type] = $field;
            $postKey = $k === '' ? '_racine' : $k;
            if ($type === 'list') {
                $rows = [];
                $fixed = ($field[4] ?? null) === 'fixed';
                $existing = $k === '' ? $current : (self::getPath($current, $k) ?? []);
                foreach ((array) ($post[$postKey] ?? []) as $i => $row) {
                    if (!$fixed && !empty($row['_suppr'])) {
                        continue;
                    }
                    $item = $fixed ? ($existing[$i] ?? []) : [];
                    $empty = true;
                    foreach ($field[3] as [$sk, , $stype]) {
                        if ($stype === 'readonly') {
                            continue;
                        }
                        $item[$sk] = self::clean($row[$sk] ?? '', $stype);
                        if ($item[$sk] !== '' && $item[$sk] !== false) {
                            $empty = $empty && $stype === 'checkbox';
                        }
                    }
                    if (!$fixed && $empty) {
                        continue;
                    }
                    $rows[(int) ($row['_ordre'] ?? $i) * 1000 + count($rows)] = $item;
                }
                ksort($rows);
                $values[$k] = array_values($rows);
            } else {
                $values[$k] = self::clean($post[$postKey] ?? '', $type);
            }
        }
        // Les liens doivent être absolus (https://…), y compris dans les listes.
        $bad = null;
        foreach ($section['fields'] as $field) {
            [$k, , $type] = $field;
            if ($type === 'url' && $values[$k] !== '' && !preg_match('#^https://#', (string) $values[$k])) {
                $bad = $values[$k];
            }
            if ($type === 'list') {
                foreach ($field[3] as [$sk, , $stype]) {
                    foreach ($values[$k] as $row) {
                        if ($stype === 'url' && ($row[$sk] ?? '') !== '' && !preg_match('#^https://#', (string) $row[$sk])) {
                            $bad = $row[$sk];
                        }
                    }
                }
            }
        }
        if ($bad !== null) {
            self::flash('Le lien « ' . $bad . ' » doit commencer par https:// — rien n\'a été enregistré.', 'error');
            Http::redirect('/admin/contenu/' . $key, 303);
        }
        // Écriture : on ne touche qu'à la partie éditée du fichier de surcharge.
        $file = STORAGE . '/content/' . $section['file'] . '.json';
        $override = json_read($file, []);
        if ($section['file'] === 'site') {
            foreach ($values as $k => $v) {
                self::setPath($override, trim($section['path'] . '.' . $k, '.'), $v);
            }
        } elseif ($section['file'] === 'sector') {
            $override = Content::get('sector');
            $override['communes'] = $values[''];
        } else {
            $override = $values[''];
        }
        Content::save($section['file'], $override);
        self::flash('Modifications enregistrées. Elles sont visibles immédiatement sur le site.');
        Http::redirect('/admin/contenu/' . $key, 303);
    }

    private static function clean(mixed $v, string $type): string|bool
    {
        if ($type === 'checkbox') {
            return !empty($v);
        }
        $v = is_scalar($v) ? (string) $v : '';
        $v = str_replace("\r", '', $v);
        $v = preg_replace('/[^\P{C}\n\t]/u', '', $v);
        $v = trim((string) $v);
        return mb_substr($v, 0, $type === 'textarea' ? 6000 : 600);
    }

    public static function getPath(array $data, string $path): mixed
    {
        foreach (explode('.', $path) as $p) {
            if (!is_array($data) || !array_key_exists($p, $data)) {
                return null;
            }
            $data = $data[$p];
        }
        return $data;
    }

    private static function setPath(array &$data, string $path, mixed $value): void
    {
        $ref = &$data;
        foreach (explode('.', $path) as $p) {
            if (!isset($ref[$p]) || !is_array($ref[$p])) {
                $ref[$p] = [];
            }
            $ref = &$ref[$p];
        }
        $ref = $value;
    }

    // ── demandes ────────────────────────────────────────────────────────────
    public static function leads(): never
    {
        self::requireAuth();
        self::render('leads', ['leads' => LeadService::all()]);
    }

    public static function lead(string $id): never
    {
        self::requireAuth();
        $lead = LeadService::find($id) ?? Http::redirect('/admin/demandes');
        self::render('lead', ['lead' => $lead]);
    }

    public static function leadAction(string $id): never
    {
        self::requireAuth();
        self::checkCsrf();
        $lead = LeadService::find($id) ?? Http::redirect('/admin/demandes');
        switch ($_POST['action'] ?? '') {
            case 'traitee':
                $lead['traitee'] = !$lead['traitee'];
                LeadService::save($lead);
                self::flash($lead['traitee'] ? 'Demande marquée comme traitée.' : 'Demande remise à traiter.');
                break;
            case 'renvoyer':
                $lead['mail']['claire'] = 'pending';
                $ok = (new LeadService())->deliver($lead);
                self::flash($ok ? 'E-mail renvoyé.' : 'L\'envoi a encore échoué : vérifiez la configuration e-mail.', $ok ? 'ok' : 'error');
                break;
            case 'supprimer':
                LeadService::delete($id);
                self::flash('Demande supprimée définitivement.');
                Http::redirect('/admin/demandes', 303);
        }
        Http::redirect('/admin/demandes/' . $id, 303);
    }

    // ── synchronisation ─────────────────────────────────────────────────────
    public static function sync(): never
    {
        self::requireAuth();
        self::checkCsrf();
        @set_time_limit(300);
        $r = (new SyncService())->run(20);
        $msg = match ($r['status']) {
            'ok' => sprintf('Synchronisation terminée : %d ajouté(s), %d modifié(s), %d retiré(s).', $r['ajoutes'], $r['modifies'], $r['desactives'])
                . (($r['ignores'] ?? 0) > 0 ? sprintf(' %d bien(s) ignoré(s) (référence vide).', $r['ignores']) : ''),
            'disabled' => 'Aucune source de biens n\'est activée (voir la documentation).',
            'busy' => 'Une synchronisation est déjà en cours.',
            default => 'Erreur : ' . ($r['error'] ?? 'inconnue'),
        };
        self::flash($msg, $r['status'] === 'ok' ? 'ok' : 'error');
        Http::redirect('/admin', 303);
    }

    // ── photos ──────────────────────────────────────────────────────────────
    public static function photos(): never
    {
        self::requireAuth();
        self::render('photos', ['slots' => Photos::SLOTS, 'gd' => Photos::available()]);
    }

    public static function uploadPhoto(): never
    {
        self::requireAuth();
        self::checkCsrf();
        $slot = (string) ($_POST['slot'] ?? '');
        try {
            if (($_POST['action'] ?? '') === 'restaurer') {
                Photos::restore($slot);
                self::flash('Photo d\'origine rétablie.');
            } else {
                Photos::replace($slot, $_FILES['photo'] ?? []);
                self::flash('Photo remplacée. Elle est visible immédiatement sur le site.');
            }
        } catch (\Throwable $e) {
            self::flash($e->getMessage(), 'error');
        }
        Http::redirect('/admin/photos', 303);
    }
}
