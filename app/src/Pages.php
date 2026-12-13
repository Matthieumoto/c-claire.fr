<?php
declare(strict_types=1);

namespace App;

use App\Leads\FormGuard;
use App\Leads\LeadService;
use App\Properties\Property;
use App\Properties\PropertyRepository as Repo;

/** Contrôleurs des pages publiques. */
final class Pages
{
    private static function sector(): array
    {
        $communes = Content::get('sector')['communes'] ?? [];
        $counts = Repo::countByCity();
        foreach ($communes as &$c) {
            $c['biens'] = $counts[$c['nom']] ?? 0;
        }
        unset($c);
        return $communes;
    }

    private static function testimonials(): array
    {
        return array_values(array_filter(Content::get('temoignages'), fn ($t) => !empty($t['texte']) && !empty($t['autorise'])));
    }

    public static function home(): never
    {
        $site = Content::site();
        $market = Market::latest();
        $seo = Seo::meta(
            'Agent immobilier à Romilly-sur-Seine — Claire KREMER',
            'Claire KREMER, agent immobilier Joya à Romilly-sur-Seine depuis 2002 : estimation offerte, maisons et appartements à vendre dans le secteur.',
            '/'
        );
        $seo['jsonld'] = [Seo::website(), Seo::agent()];
        View::page('pages/home', [
            'seo' => $seo,
            'page' => 'accueil',
            'featured' => Repo::featured(3),
            'stats' => Repo::stats(),
            'market' => $market,
            'hist' => Market::commune()['histogramme'] ?? null,
            'sector' => self::sector(),
            'testimonials' => self::testimonials(),
            'heroPreload' => true,
        ]);
    }

    public static function biens(): never
    {
        $q = array_map(fn ($v) => is_string($v) ? mb_substr(trim($v), 0, 40) : '', $_GET);
        $list = Repo::filter($q);
        $all = Repo::active();
        // Tous les biens sont rendus (ordre du tri choisi) ; ceux hors filtre sont masqués,
        // ce qui permet au JS d'élargir la recherche sans recharger la page.
        $matched = array_flip(array_map(fn ($p) => $p->ref(), $list));
        $ordered = Repo::filter(['tri' => $q['tri'] ?? 'recent']);
        $cities = [];
        foreach ($all as $p) {
            $cities[slugify($p->city())] = $p->city();
        }
        asort($cities);
        $total = count($all);
        $seo = Seo::meta(
            'Biens à vendre à Romilly-sur-Seine — Claire KREMER',
            $total
                ? Seo::fitDescription($total . ' ' . pluriel($total, 'bien') . ' à vendre à Romilly-sur-Seine et alentours, présentés par Claire KREMER : photos, visites virtuelles, DPE et prix.', 'Estimation offerte.')
                : 'Les biens à vendre présentés par Claire KREMER, agent immobilier du réseau Joya à Romilly-sur-Seine et dans les communes voisines.',
            '/biens'
        );
        if (array_filter($q)) {
            $seo['noindex'] = false;
            $seo['robots'] = 'noindex, follow';
        }
        $seo['jsonld'] = [Seo::breadcrumbs([['Accueil', '/'], ['Biens à vendre', '/biens']])];
        View::page('pages/biens', [
            'seo' => $seo, 'page' => 'biens', 'list' => $list, 'ordered' => $ordered, 'matched' => $matched, 'total' => $total, 'q' => $q,
            'cities' => $cities, 'types' => Repo::types(), 'stats' => Repo::stats(),
        ]);
    }

    public static function bien(string $slug): never
    {
        $ref = strtoupper((string) preg_replace('/^.*-/', '', $slug));
        $p = Repo::find($ref);
        if (!$p) {
            self::notFound();
        }
        if ($p->d['slug'] !== $slug) {
            Http::redirect($p->url(), 301);
        }
        $lt = Seo::listingTitle($p);
        $price = $p->d['price'] ? html_entity_decode(strip_tags(euros($p->d['price']))) : '';
        $short = Seo::listingTitle($p, false);
        $title = Seo::fitTitle(
            ...($price ? [$lt . ' — ' . $price . ' — Claire KREMER', $lt . ' — ' . $price] : []),
            ...[$lt . ' — Claire KREMER', $lt, $short . ' — Claire KREMER', $short]
        );
        $descText = trim(html_entity_decode(strip_tags((string) $p->d['description']), ENT_QUOTES, 'UTF-8'));
        $desc = Seo::fitDescription(
            $p->typeLabel() . ' à vendre à ' . $p->city() . ' : ' . $p->factsLine(true, false) . ($price ? ' · ' . $price : '') . '. ' . preg_replace('/\s+/u', ' ', $descText),
            'Visite avec Claire KREMER.'
        );
        $seo = Seo::meta($title, $desc, $p->url(), [
            'image' => $p->mainImage()['src'] ?? absolute_url('/assets/img/og/og-default.jpg'),
            'imageAlt' => $p->altFor(0),
            'imageWidth' => null, 'imageHeight' => null,
        ]);
        $seo['jsonld'] = [
            Seo::listing($p),
            Seo::breadcrumbs([['Accueil', '/'], ['Biens à vendre', '/biens'], [$p->displayName(), $p->url()]]),
        ];
        $sector = self::sector();
        $commune = null;
        foreach ($sector as $c) {
            if (strcasecmp($c['nom'], $p->city()) === 0) {
                $commune = $c;
            }
        }
        if (!$p->isActive()) {
            $seo['noindex'] = true;
        }
        View::page('pages/bien', [
            'seo' => $seo, 'page' => 'bien', 'p' => $p,
            'others' => Repo::byCity($p->city(), $p->ref(), 3) ?: array_slice(array_filter(Repo::active(), fn ($o) => $o->ref() !== $p->ref()), 0, 3),
            'commune' => $commune, 'sector' => $sector,
            'token' => FormGuard::token(),
        ], $p->isActive() ? 200 : 410);
    }

    public static function estimation(array $form = []): never
    {
        $seo = Seo::meta(
            'Estimation immobilière à Romilly-sur-Seine — Claire KREMER',
            'Faites estimer votre maison ou appartement à Romilly-sur-Seine : visite, comparaison avec les ventes réelles du secteur. Offert, sans engagement.',
            '/estimation'
        );
        $seo['jsonld'] = [Seo::breadcrumbs([['Accueil', '/'], ['Estimation', '/estimation']])];
        View::page('pages/estimation', [
            'seo' => $seo, 'page' => 'estimation',
            'market' => Market::commune(), 'latest' => Market::latest(), 'latestAppt' => Market::latest('10323', 'appartements'),
            'token' => FormGuard::token(), 'form' => $form,
        ], $form ? 422 : 200);
    }

    public static function claire(): never
    {
        $seo = Seo::meta(
            'Claire KREMER, agent immobilier à Romilly-sur-Seine',
            'Qui est Claire KREMER ? Agent immobilier Joya à Romilly-sur-Seine, dans l\'immobilier depuis 2002 : sa promesse, son secteur, sa façon de travailler.',
            '/claire',
            ['type' => 'profile']
        );
        $seo['jsonld'] = [Seo::person(), Seo::breadcrumbs([['Accueil', '/'], ['Claire', '/claire']])];
        View::page('pages/claire', ['seo' => $seo, 'page' => 'claire', 'stats' => Repo::stats(), 'testimonials' => self::testimonials()]);
    }

    public static function secteur(): never
    {
        $seo = Seo::meta(
            'Immobilier à Romilly-sur-Seine et alentours — Claire KREMER',
            'Le secteur de Claire KREMER : Romilly-sur-Seine et les communes voisines de la vallée de la Seine. Prix de vente réels (DVF), biens à vendre, distances.',
            '/secteur'
        );
        $seo['jsonld'] = [Seo::breadcrumbs([['Accueil', '/'], ['Secteur', '/secteur']])];
        View::page('pages/secteur', [
            'seo' => $seo, 'page' => 'secteur', 'sector' => self::sector(),
            'market' => Market::commune(), 'latest' => Market::latest(), 'latestAppt' => Market::latest('10323', 'appartements'),
        ]);
    }

    public static function commune(string $slug): never
    {
        $c = null;
        foreach (self::sector() as $x) {
            if ($x['slug'] === $slug && !empty($x['publie'])) {
                $c = $x;
            }
        }
        if (!$c) {
            self::notFound();
        }
        $biens = Repo::byCity($c['nom']);
        $market = Market::commune($c['insee']);
        $seo = Seo::meta(
            Seo::fitTitle(
                'Immobilier à ' . $c['nom'] . ' : prix et annonces — Claire KREMER',
                'Immobilier à ' . $c['nom'] . ' — Claire KREMER',
                'Immobilier à ' . $c['nom']
            ),
            Seo::fitDescription(
                'Acheter ou vendre à ' . $c['nom'] . ' (' . $c['codePostal'] . ') : prix de vente réels, biens à vendre présentés par Claire KREMER, estimation offerte.',
                'Agent immobilier Joya.'
            ),
            '/immobilier/' . $c['slug']
        );
        $seo['jsonld'] = [Seo::breadcrumbs([['Accueil', '/'], ['Secteur', '/secteur'], [$c['nom'], '/immobilier/' . $c['slug']]])];
        View::page('pages/commune', [
            'seo' => $seo, 'page' => 'commune', 'c' => $c, 'biens' => $biens, 'market' => $market,
            'latest' => $market ? Market::latest($c['insee']) : null,
            'latestAppt' => $market ? Market::latest($c['insee'], 'appartements') : null,
        ]);
    }

    public static function contact(array $form = []): never
    {
        $seo = Seo::meta(
            'Contacter Claire KREMER — Immobilier à Romilly-sur-Seine',
            'Téléphone, e-mail, rendez-vous ou questionnaire en ligne : contactez Claire KREMER pour vendre, estimer ou acheter à Romilly-sur-Seine et alentours.',
            '/contact'
        );
        $seo['jsonld'] = [Seo::breadcrumbs([['Accueil', '/'], ['Contact', '/contact']])];
        $prefill = [];
        foreach (['projet', 'bienRef', 'typeBien', 'communes', 'budget', 'surfaceMin', 'chambresMin'] as $k) {
            if (isset($_GET[$k]) && is_string($_GET[$k])) {
                $prefill[$k] = mb_substr($_GET[$k], 0, 80);
            }
        }
        View::page('pages/contact', [
            'seo' => $seo, 'page' => 'contact', 'token' => FormGuard::token(),
            'form' => $form ?: ['values' => $prefill],
        ], $form ? 422 : 200);
    }

    /** Envoi classique (sans JavaScript) ou via fetch (JSON). */
    public static function submitLead(): never
    {
        $input = Http::input();
        $result = (new LeadService())->submit($input);
        if (Http::isJsonRequest()) {
            Http::json(array_diff_key($result, ['data' => 1, 'status' => 1]), $result['status']);
        }
        if ($result['ok']) {
            Http::redirect('/merci?demande=' . rawurlencode($result['id']), 303);
        }
        $form = ['values' => $input, 'errors' => $result['errors'] ?? [], 'message' => $result['message'] ?? ''];
        if (($input['origine'] ?? '') === '/estimation') {
            self::estimation($form);
        }
        self::contact($form);
    }

    public static function merci(): never
    {
        $id = preg_match('/^CC-\d{6}-[A-Z0-9]{4}$/', (string) ($_GET['demande'] ?? '')) ? $_GET['demande'] : null;
        $seo = Seo::meta('Demande envoyée — Claire KREMER', 'Votre demande a bien été transmise à Claire KREMER.', '/merci', ['noindex' => true]);
        View::page('pages/merci', ['seo' => $seo, 'page' => 'merci', 'id' => $id]);
    }

    public static function token(): never
    {
        Http::json(['jeton' => FormGuard::token()]);
    }

    public static function legal(string $which): never
    {
        $titles = [
            'mentions-legales' => ['Mentions légales', 'Mentions légales du site c-claire.fr : éditeur, carte professionnelle, garantie financière, assurance, hébergement et médiateur de la consommation.'],
            'confidentialite' => ['Politique de confidentialité', 'Comment Claire KREMER utilise et protège les données envoyées via le site c-claire.fr (estimation, contact), et comment exercer vos droits RGPD.'],
            'cookies' => ['Cookies', 'Le site c-claire.fr ne dépose aucun cookie de mesure d\'audience ni de publicité : inventaire complet de ce que le site utilise, sans bandeau.'],
        ];
        [$t, $d] = $titles[$which];
        $seo = Seo::meta($t . ' — Claire KREMER', $d, '/' . $which);
        View::page('pages/' . $which, ['seo' => $seo, 'page' => $which, 'legal' => Content::site()['legal']]);
    }

    public static function blog(): never
    {
        $articles = Blog::published();
        $seo = Seo::meta(
            'Blog immobilier dans l\'Aube — Claire KREMER',
            'Acheter, vendre, habiter dans l\'Aube : Claire KREMER, agent immobilier à Romilly-sur-Seine, répond aux questions que vous vous posez.',
            '/blog',
            ['noindex' => $articles === []]
        );
        $seo['jsonld'] = [Seo::breadcrumbs([['Accueil', '/'], ['Blog', '/blog']])];
        View::page('pages/blog', ['seo' => $seo, 'page' => 'blog', 'articles' => $articles]);
    }

    public static function article(string $slug): never
    {
        $a = Blog::find($slug);
        if (!$a) {
            self::notFound();
        }
        $path = '/blog/' . $a['slug'];
        $seo = Seo::meta($a['titre'], $a['description'], $path, ['type' => 'article']);
        $seo['jsonld'] = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $a['titre'],
                'description' => $seo['description'],
                'datePublished' => $a['date'],
                'mainEntityOfPage' => absolute_url($path),
                'author' => ['@type' => 'Person', 'name' => 'Claire KREMER', 'url' => absolute_url('/claire')],
            ],
            Seo::breadcrumbs([['Accueil', '/'], ['Blog', '/blog'], [$a['titre'], $path]]),
        ];
        View::page('pages/article', ['seo' => $seo, 'page' => 'article', 'a' => $a]);
    }

    public static function sitemap(): never
    {
        $urls = [['/', 'weekly', '1.0'], ['/biens', 'daily', '0.9'], ['/estimation', 'monthly', '0.9'], ['/claire', 'monthly', '0.7'],
            ['/secteur', 'monthly', '0.7'], ['/contact', 'yearly', '0.6'], ['/mentions-legales', 'yearly', '0.2'], ['/confidentialite', 'yearly', '0.2'], ['/cookies', 'yearly', '0.1']];
        foreach (self::sector() as $c) {
            if (!empty($c['publie'])) {
                $urls[] = ['/immobilier/' . $c['slug'], 'monthly', '0.7'];
            }
        }
        $articles = Blog::published();
        if ($articles !== []) {
            $urls[] = ['/blog', 'weekly', '0.6'];
            foreach ($articles as $a) {
                $urls[] = ['/blog/' . $a['slug'], 'monthly', '0.6'];
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as [$u, $f, $pr]) {
            $xml .= '<url><loc>' . e(absolute_url($u)) . '</loc><changefreq>' . $f . '</changefreq><priority>' . $pr . '</priority></url>' . "\n";
        }
        foreach (Repo::active() as $p) {
            $xml .= '<url><loc>' . e(absolute_url($p->url())) . '</loc><lastmod>' . date('Y-m-d', (int) ($p->d['updatedAt'] ?? time())) . '</lastmod><changefreq>weekly</changefreq><priority>0.8</priority>';
            foreach (array_slice($p->images(), 0, 5) as $img) {
                $xml .= '<image:image><image:loc>' . e($img['src']) . '</image:loc></image:image>';
            }
            $xml .= '</url>' . "\n";
        }
        $xml .= '</urlset>';
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo $xml;
        exit;
    }

    public static function robots(): never
    {
        header('Content-Type: text/plain; charset=utf-8');
        if (!Config::isProduction()) {
            echo "User-agent: *\nDisallow: /\n";
            exit;
        }
        echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\nDisallow: /merci\n\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
        exit;
    }

    public static function notFound(): never
    {
        $seo = Seo::meta('Page introuvable — Claire KREMER', 'Cette page n\'existe pas ou plus.', $_SERVER['REQUEST_URI'] ?? '/', ['noindex' => true]);
        $wasProperty = str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/biens/');
        View::page('pages/404', ['seo' => $seo, 'page' => '404', 'wasProperty' => $wasProperty, 'featured' => Repo::featured(3)], 404);
    }
}
