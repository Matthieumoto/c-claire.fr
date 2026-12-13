<?php
declare(strict_types=1);

namespace App;

/**
 * Articles du blog : un fichier content/blog/<slug>.json par article.
 * Règle : un article n'est visible que s'il répond à au moins une question.
 */
final class Blog
{
    private const SLUG = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /** @return list<string> Ce qui empêche la publication (vide = publiable). */
    public static function errors(array $a): array
    {
        $errors = [];
        foreach (['titre', 'description'] as $k) {
            if (!self::filled($a[$k] ?? null)) {
                $errors[] = "champ « $k » manquant";
            }
        }
        $date = is_string($a['date'] ?? null) ? $a['date'] : '';
        // Le format est filtré d'abord : createFromFormat plante sur un caractère nul.
        $d = preg_match('/^\d{4}-\d{2}-\d{2}\z/', $date) ? \DateTime::createFromFormat('!Y-m-d', $date) : false;
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = 'date invalide (attendu : AAAA-MM-JJ)';
        }
        $sources = is_array($a['sources'] ?? null) ? $a['sources'] : [];
        $ok = array_filter($sources, fn ($s) => is_array($s) && self::filled($s['titre'] ?? null)
            && is_string($s['url'] ?? null) && preg_match('#^https://[^\s"<>\\\\]+\z#', $s['url']));
        if (count($ok) < 2 || count($ok) !== count($sources)) {
            $errors[] = 'il faut au moins 2 sources, chacune avec un titre et une adresse https';
        }
        $questions = $a['questions'] ?? null;
        if (!is_array($questions) || $questions === []) {
            return [...$errors, 'aucune question : un article doit répondre à au moins une question'];
        }
        foreach ($questions as $q) {
            $text = is_array($q) && is_string($q['question'] ?? null) ? self::trimAll($q['question']) : '';
            if (!preg_match('/\p{L}.*\?\z/us', $text)) {
                $errors[] = 'question invalide (elle doit finir par « ? »)';
            } elseif (self::paragraphs($q['reponse'] ?? null) === []) {
                $errors[] = "question sans réponse : $text";
            }
        }
        return $errors;
    }

    /** @return list<array> Articles visibles, du plus récent au plus ancien. */
    public static function published(?string $dir = null, ?string $today = null): array
    {
        $list = [];
        foreach (glob(($dir ?? CONTENT . '/blog') . '/*.json') ?: [] as $file) {
            $a = self::find(basename($file, '.json'), $dir, $today);
            if ($a !== null) {
                $list[] = $a;
            }
        }
        usort($list, fn ($x, $y) => [$y['date'], $x['slug']] <=> [$x['date'], $y['slug']]);
        return $list;
    }

    public static function find(string $slug, ?string $dir = null, ?string $today = null): ?array
    {
        if (!preg_match(self::SLUG, $slug)) {
            return null;
        }
        $a = json_read(($dir ?? CONTENT . '/blog') . "/$slug.json", null);
        if (!is_array($a) || ($a['publie'] ?? false) !== true || self::errors($a) !== []) {
            return null;
        }
        return $a['date'] <= ($today ?? date('Y-m-d')) ? ['slug' => $slug] + $a : null;
    }

    private const PHOTO = '#^(blog|claire|lieux|video)/[a-z0-9]+(-[a-z0-9]+)*\z#';

    /** @return array{stem: string, alt: string}|null Photo du site choisie par l'article. */
    public static function photo(array $a): ?array
    {
        $i = $a['image'] ?? null;
        if (!is_array($i) || !is_string($i['stem'] ?? null) || !preg_match(self::PHOTO, $i['stem']) || !self::filled($i['alt'] ?? null)) {
            return null;
        }
        return ['stem' => $i['stem'], 'alt' => $i['alt']];
    }

    /** @return array{url: string, alt: string}|null Schéma public/assets/img/blog/<slug>.svg. */
    public static function schema(array $a): ?array
    {
        return self::svg($a, 'schema', '');
    }

    /** @return array{url: string, alt: string}|null Dessin <slug>-illu.svg, qui remplace la photo. */
    public static function illustration(array $a): ?array
    {
        return self::svg($a, 'illustration', '-illu');
    }

    private static function svg(array $a, string $field, string $suffix): ?array
    {
        $slug = is_string($a['slug'] ?? null) ? $a['slug'] : '';
        $alt = $a[$field]['alt'] ?? null;
        $file = "img/blog/$slug$suffix.svg";
        if (!preg_match(self::SLUG, $slug) || !self::filled($alt) || !is_file(PUBLIC_DIR . "/assets/$file")) {
            return null;
        }
        return ['url' => asset($file), 'alt' => $alt];
    }

    /**
     * Paragraphes en texte simple vers HTML sûr. Seules syntaxes reconnues :
     * [texte](/page) ou [texte](https://site) et les listes « - élément ».
     */
    public static function html(mixed $paragraphs): string
    {
        $out = '';
        foreach (self::paragraphs($paragraphs) as $p) {
            $lines = explode("\n", $p);
            $isList = array_filter($lines, fn ($l) => !str_starts_with($l, '- ')) === [];
            $out .= $isList
                ? '<ul>' . implode('', array_map(fn ($l) => '<li>' . self::inline(substr($l, 2)) . '</li>', $lines)) . '</ul>'
                : '<p>' . self::inline($p) . '</p>';
        }
        return $out;
    }

    private static function inline(string $text): string
    {
        return preg_replace_callback(
            '#\[([^\]]+)\]\((/(?!/)[^)\s\\\\]*|https://[^)\s\\\\]+)\)#',
            fn ($m) => '<a href="' . $m[2] . '"' . ($m[2][0] === '/' ? '' : ' rel="noopener"') . '>' . $m[1] . '</a>',
            e($text)
        );
    }

    /** @return list<string> */
    private static function paragraphs(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        return array_values(array_filter(array_map(fn ($p) => is_string($p) ? self::trimAll($p) : '', $value), fn ($p) => $p !== ''));
    }

    private static function filled(mixed $value): bool
    {
        return is_string($value) && self::trimAll($value) !== '';
    }

    /** trim() étendu aux espaces insécables et caractères invisibles (copier-coller depuis Word). */
    private static function trimAll(string $text): string
    {
        return (string) preg_replace('/^[\s\p{Z}\p{Cf}]+|[\s\p{Z}\p{Cf}]+$/u', '', $text);
    }
}
