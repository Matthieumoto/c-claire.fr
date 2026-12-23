<?php
declare(strict_types=1);

/** Échappement HTML. */
function e(mixed $value): string
{
    $s = (string) ($value ?? '');
    // Typographie française : espace insécable avant ? ! : ; » et après «
    if (preg_match('/ [?!:;»]|« /u', $s)) {
        $s = preg_replace(['/ ([?!:;»])/u', '/« /u'], ["\u{00A0}$1", "«\u{00A0}"], $s);
    }
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL d'un asset avec empreinte de cache. */
function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(base_convert((string) filemtime($file), 10, 36), -6) : '0';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function absolute_url(string $path = '/'): string
{
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }
    return App\Config::url() . '/' . ltrim($path, '/');
}

/** Format français : 69 000 € (espaces fines insécables). */
function euros(int|float|null $amount): string
{
    if ($amount === null) {
        return '';
    }
    return number_format((float) $amount, 0, ',', "\u{00A0}") . "\u{00A0}€";
}

function nombre(int|float|null $n, int $dec = 0): string
{
    if ($n === null) {
        return '';
    }
    $s = number_format((float) $n, $dec, ',', "\u{00A0}");
    if ($dec > 0) {
        $s = rtrim(rtrim($s, '0'), ',');
    }
    return $s;
}

function m2(int|float|null $n): string
{
    return $n === null ? '' : nombre($n, 2) . "\u{00A0}m²";
}

function ascii(string $s): string
{
    static $map = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'ß' => 'ss',
        '’' => "'", '‘' => "'", '«' => '"', '»' => '"',
    ];
    return strtr(mb_strtolower($s), $map);
}

function slugify(string $s): string
{
    $s = preg_replace('/[^a-z0-9]+/', '-', ascii($s));
    return trim((string) $s, '-');
}

/** « Louna » à partir de « LOUNA » ou « marie-anne ». */
function prenom_case(string $s): string
{
    $s = mb_strtolower(trim($s));
    return preg_replace_callback('/(^|[-\s\'’])(\p{L})/u', fn ($m) => $m[1] . mb_strtoupper($m[2]), $s);
}

function pluriel(int|float $n, string $singulier, ?string $pluriel = null): string
{
    return $n >= 2 ? ($pluriel ?? $singulier . 's') : $singulier;
}

function date_fr(int $ts, string $format = 'j F Y'): string
{
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $out = date($format, $ts);
    return str_replace(
        ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        $mois,
        $out
    );
}

/** Téléphone affiché → lien tel: */
function tel_href(string $tel): string
{
    $digits = preg_replace('/[^\d+]/', '', $tel);
    if (str_starts_with($digits, '0')) {
        $digits = '+33' . substr($digits, 1);
    }
    return 'tel:' . $digits;
}

/** Nettoie un fragment HTML externe : ne garde que la mise en forme simple. */
function clean_html(?string $html): string
{
    if ($html === null || trim($html) === '') {
        return '';
    }
    $html = preg_replace('#<br[^>]*>#i', "\n", $html);
    $html = preg_replace('#</p>#i', "\n\n", $html);
    $html = html_entity_decode(strip_tags($html, '<strong><b><em><i><a>'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // On ré-échappe tout puis on réautorise strong/em.
    $safe = htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
    $safe = preg_replace('#&lt;(/?)(strong|b|em|i)&gt;#i', '<$1$2>', $safe);
    $safe = preg_replace('#&lt;/?a[^&]*&gt;#i', '', $safe);
    $safe = str_replace("\u{00A0}", ' ', $safe);
    $paras = preg_split("/\n{2,}/", trim($safe));
    $out = '';
    foreach ($paras as $p) {
        $p = trim($p);
        if ($p !== '') {
            $out .= '<p>' . nl2br($p, false) . '</p>';
        }
    }
    return $out;
}

function json_read(string $file, mixed $default = []): mixed
{
    if (!is_file($file)) {
        return $default;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return $data ?? $default;
}

/** Écriture atomique (fichier temporaire + rename). */
function json_write(string $file, mixed $data): void
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    rename($tmp, $file);
}

function log_line(string $channel, string $message, array $context = []): void
{
    $line = date('c') . ' [' . $channel . '] ' . $message;
    if ($context) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    @file_put_contents(STORAGE . '/logs/' . $channel . '-' . date('Y-m') . '.log', $line . "\n", FILE_APPEND | LOCK_EX);
}

/** URL http(s) uniquement (sinon chaîne vide) : écarte javascript:, data:, file:, etc. */
function http_url(mixed $url): string
{
    $url = trim((string) ($url ?? ''));
    return preg_match('#^https?://[^\s<>"\'\\\\]+$#i', $url) ? $url : '';
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Valeur placeholder juridique visible tant qu'elle n'est pas renseignée. */
function a_fournir(?string $value, string $what): string
{
    $value = trim((string) $value);
    if ($value !== '') {
        return e($value);
    }
    return '<mark class="todo">[À FOURNIR : ' . e($what) . ']</mark>';
}

/**
 * Emplacement d'une image du site : version remplacée par Claire dans l'admin
 * (storage/content/media.json) ou version d'origine (public/assets/img).
 * @return array{0:string,1:string} [chemin disque sans suffixe, URL sans suffixe]
 */
function img_base(string $stem): array
{
    static $map = null;
    $map ??= json_read(STORAGE . '/content/media.json', []);
    if (isset($map[$stem]) && preg_match('#^media/site/[a-z0-9\-]+$#', $map[$stem])) {
        return [PUBLIC_DIR . '/' . $map[$stem], '/' . $map[$stem]];
    }
    return [PUBLIC_DIR . '/assets/img/' . $stem, '/assets/img/' . $stem];
}

/** Largeurs disponibles pour une image (tools/build_images.py ou remplacement admin). */
function img_widths(string $stem): array
{
    static $cache = [];
    if (!isset($cache[$stem])) {
        $w = [];
        foreach (glob(img_base($stem)[0] . '-*.webp') ?: [] as $f) {
            if (preg_match('/-(\d+)\.webp$/', $f, $m)) {
                $w[] = (int) $m[1];
            }
        }
        sort($w);
        $cache[$stem] = $w;
    }
    return $cache[$stem];
}

/**
 * <picture> AVIF + WebP (+ JPEG) pour un asset local.
 * $opts : class, loading (lazy|eager), fetchpriority, width, height, jpg (bool), imgClass, attrs
 */
function picture(string $stem, string $sizes, string $alt, array $opts = []): string
{
    $widths = img_widths($stem);
    if (!$widths) {
        return '';
    }
    [$fs, $url] = img_base($stem);
    $set = fn (string $ext) => implode(', ', array_map(fn ($w) => $url . '-' . $w . '.' . $ext . ' ' . $w . 'w', $widths));
    $fallbackExt = ($opts['jpg'] ?? true) && is_file($fs . '-' . $widths[0] . '.jpg') ? 'jpg' : 'webp';
    $hasAvif = is_file($fs . '-' . $widths[0] . '.avif');
    $mid = $widths[(int) floor(count($widths) / 2)];
    $attrs = '';
    foreach (['width', 'height', 'fetchpriority'] as $a) {
        if (isset($opts[$a])) {
            $attrs .= ' ' . $a . '="' . e($opts[$a]) . '"';
        }
    }
    $attrs .= ' ' . ($opts['attrs'] ?? '');
    $loading = $opts['loading'] ?? 'lazy';
    $html = '<picture' . (isset($opts['class']) ? ' class="' . e($opts['class']) . '"' : '') . '>'
        . ($hasAvif ? '<source type="image/avif" srcset="' . $set('avif') . '" sizes="' . e($sizes) . '">' : '')
        . '<source type="image/webp" srcset="' . $set('webp') . '" sizes="' . e($sizes) . '">'
        . '<img src="' . $url . '-' . $mid . '.' . $fallbackExt . '"'
        . ($fallbackExt === 'jpg' ? ' srcset="' . $set('jpg') . '" sizes="' . e($sizes) . '"' : '')
        . ' alt="' . e($alt) . '" loading="' . $loading . '" decoding="' . ($loading === 'eager' ? 'sync' : 'async') . '"'
        . (isset($opts['imgClass']) ? ' class="' . e($opts['imgClass']) . '"' : '') . $attrs . '>'
        . '</picture>';
    return $html;
}

/** Photo d'un bien : variantes locales (WebP/AVIF) si disponibles, sinon tailles de la source. */
function property_image(array $img, string $sizes, string $alt, array $opts = []): string
{
    $loading = $opts['loading'] ?? 'lazy';
    $attrs = ' alt="' . e($alt) . '" loading="' . $loading . '" decoding="async"'
        . (isset($opts['fetchpriority']) ? ' fetchpriority="' . e($opts['fetchpriority']) . '"' : '')
        . (isset($opts['imgClass']) ? ' class="' . e($opts['imgClass']) . '"' : '')
        . ' ' . ($opts['attrs'] ?? '');
    $v = $img['variants'] ?? null;
    if ($v && !empty($v['webp'])) {
        $set = fn (array $list) => implode(', ', array_map(fn ($w, $u) => $u . ' ' . $w . 'w', array_keys($list), $list));
        $first = reset($v['webp']);
        $html = '<picture>';
        if (!empty($v['avif'])) {
            $html .= '<source type="image/avif" srcset="' . e($set($v['avif'])) . '" sizes="' . e($sizes) . '">';
        }
        $html .= '<img src="' . e($first) . '" srcset="' . e($set($v['webp'])) . '" sizes="' . e($sizes) . '"'
            . ' width="' . (int) $v['w'] . '" height="' . (int) $v['h'] . '"' . $attrs . '></picture>';
        return $html;
    }
    $small = ($opts['small'] ?? false) ? $img['small'] . ' 130w, ' : '';
    return '<img src="' . e($img['large'] ?? $img['src']) . '" srcset="' . e($small . ($img['large'] ?? $img['src']) . ' 700w, ' . $img['src'] . ' 1536w') . '"'
        . ' sizes="' . e($sizes) . '" width="1536" height="1024"' . $attrs . '>';
}

/** Couleurs officielles de l'étiquette énergie (pastille informative). */
function dpe_color(?string $letter): string
{
    return ['A' => '#009C6D', 'B' => '#52B153', 'C' => '#78BD76', 'D' => '#F4E70F', 'E' => '#F0B50F', 'F' => '#EB8235', 'G' => '#D7221F'][$letter ?? ''] ?? '#999';
}

function icon(string $name): string
{
    static $icons = [
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'arrow-out' => '<path d="M7 17 17 7m-8 0h8v8"/>',
        'phone' => '<path d="M6.6 3.5 9 3.9l1.2 4-2 1.6a12 12 0 0 0 6.3 6.3l1.6-2 4 1.2.4 2.4c-.2 1.3-1.3 2.1-2.6 2.1C10 19.5 4.5 14 4.5 6.1c0-1.3.8-2.4 2.1-2.6Z"/>',
        'mail' => '<path d="M3.5 6.5h17v11h-17z"/><path d="m3.5 7 8.5 6.5L20.5 7"/>',
        'calendar' => '<path d="M4 6.5h16v13H4zM4 10.5h16M8.5 4v4M15.5 4v4"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'chevron-left' => '<path d="m14.5 5.5-6.5 6.5 6.5 6.5"/>',
        'chevron-right' => '<path d="m9.5 5.5 6.5 6.5-6.5 6.5"/>',
        'play' => '<path d="M8 5.5v13l10.5-6.5z"/>',
        'cube' => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'filter' => '<path d="M4 7h16M7 12h10M10 17h4"/>',
        'pin' => '<path d="M12 21s-6.5-6.2-6.5-11a6.5 6.5 0 0 1 13 0c0 4.8-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.2"/>',
        'grid' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
    ];
    return '<svg class="icon icon--' . $name . '" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' . ($icons[$name] ?? '') . '</svg>';
}

/** URL d'intégration respectueuse de la vie privée pour une vidéo YouTube. */
function youtube_embed(?string $url): ?string
{
    if (!$url || !preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,15})#', $url, $m)) {
        return null;
    }
    return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1';
}

/** Visite virtuelle : seuls les hébergeurs connus sont intégrés (sinon lien externe). */
function tour_embed(?string $url): ?string
{
    if ($url && preg_match('#^https://(tour\.giraffe360\.com|my\.matterport\.com)/#', $url)) {
        return $url;
    }
    return null;
}

/**
 * Maquette 3D d'un bien, rangée par référence dans content/visites-3d.json (la synchronisation Netty n'y touche pas).
 * Une entrée incomplète, une adresse non https ou une image absente : le bloc ne s'affiche pas.
 *
 * @return array{url: string, image: string}|null
 */
function visite_3d(string $ref, mixed $list = null): ?array
{
    // Une faute de frappe dans le fichier ne doit jamais casser les fiches.
    $list ??= json_read(CONTENT . '/visites-3d.json', []);
    $v = is_array($list) ? array_change_key_case($list, CASE_UPPER)[strtoupper($ref)] ?? null : null;
    if (!is_array($v) || !is_string($v['url'] ?? null) || !is_string($v['image'] ?? null)) {
        return null;
    }
    $url = http_url($v['url']);
    $image = $v['image'];
    if (!str_starts_with($url, 'https://') || !preg_match('#^img/[\w/-]+\.webp$#', $image) || !is_file(PUBLIC_DIR . '/assets/' . $image)) {
        return null;
    }
    return ['url' => $url, 'image' => $image];
}

/** Couleurs de l'étiquette climat (GES). */
function ges_color(?string $letter): string
{
    return ['A' => '#A3DBFC', 'B' => '#8AB5D2', 'C' => '#7692B1', 'D' => '#5E708D', 'E' => '#4D5271', 'F' => '#393551', 'G' => '#281B35'][$letter ?? ''] ?? '#999';
}

/** ucfirst compatible UTF-8 (« à revoir » → « À revoir »). */
function ucfirst_u(string $s): string
{
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}

/**
 * Coordonnées de Claire en image cliquable : ni l'e-mail ni les numéros ne sont écrits en texte
 * dans les pages, pour échapper aux robots de collecte. Le lien réel (mailto: ou tel:) est codé
 * en base64 dans data-contact et ouvert par public/assets/js/app.js au clic. Sans JavaScript,
 * le lien mène au formulaire de contact. Images : bin/contact-images.sh.
 *
 * @param string $kind  "mail", "tel" (téléphone de Claire) ou "agence" (téléphone de l'agence)
 * @param string $tone  "encre" (texte sombre, fond clair) ou "clair" (texte clair, fond sombre)
 * @param string $class classes CSS ajoutées au lien
 * @param bool   $icon  ajoute l'icône du téléphone avant l'image
 */
function contact_link(string $kind, string $tone = 'encre', string $class = '', bool $icon = false): string
{
    $site = \App\Content::site();
    $tone = $tone === 'clair' ? 'clair' : 'encre';
    [$file, $href, $label] = match ($kind) {
        'mail' => ['email', 'mailto:' . $site['contact']['email'], 'Écrire un e-mail à Claire'],
        'agence' => ['tel-agence', tel_href($site['agence']['telephone']), "Appeler l'agence"],
        default => ['tel-claire', tel_href($site['contact']['telephone']), 'Appeler Claire'],
    };
    $path = "img/contact/$file-$tone.png";
    $size = @getimagesize(PUBLIC_DIR . "/assets/$path") ?: [646, 105];
    $fallback = $kind === 'mail' ? '/contact#questionnaire' : '/contact';
    return '<a class="contact-img contact-img--' . ($kind === 'mail' ? 'mail' : 'tel') . ($class !== '' ? ' ' . e($class) : '') . '"'
        . ' href="' . $fallback . '" data-contact="' . base64_encode($href) . '" aria-label="' . e($label) . '">'
        . ($icon ? icon($kind === 'mail' ? 'mail' : 'phone') : '')
        . '<img src="' . e(asset($path)) . '" width="' . (int) $size[0] . '" height="' . (int) $size[1] . '" alt="" decoding="async">'
        . '</a>';
}
