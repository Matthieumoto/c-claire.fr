<?php
declare(strict_types=1);

namespace App;

use App\Properties\Property;

/** Métadonnées, Open Graph et données structurées schema.org. */
final class Seo
{
    public const TITLE_MAX = 60;
    public const DESC_MIN = 120;
    public const DESC_MAX = 155;

    /** Premier titre de la liste qui tient en TITLE_MAX caractères (du plus complet au plus court). */
    public static function fitTitle(string ...$candidates): string
    {
        foreach ($candidates as $t) {
            if (mb_strlen($t) <= self::TITLE_MAX) {
                return $t;
            }
        }
        return self::cut(end($candidates), self::TITLE_MAX);
    }

    /** Description entre DESC_MIN et DESC_MAX caractères : complétée par $fillers si trop courte, coupée proprement si trop longue. */
    public static function fitDescription(string $text, string ...$fillers): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        foreach ($fillers as $f) {
            if (mb_strlen($text) >= self::DESC_MIN) {
                break;
            }
            if (mb_strlen($text . ' ' . $f) <= self::DESC_MAX) {
                $text .= ' ' . $f;
            }
        }
        return mb_strlen($text) > self::DESC_MAX ? self::cut($text, self::DESC_MAX) : $text;
    }

    private static function cut(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $head = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($head, ' ');
        if ($space !== false && $space > $max * 0.6) {
            $head = mb_substr($head, 0, $space);
        }
        return rtrim($head, " ,;:.—-") . '…';
    }

    public static function meta(string $title, string $description, string $path, array $extra = []): array
    {
        return $extra + [
            'title' => self::fitTitle($title),
            'description' => self::fitDescription($description),
            'canonical' => absolute_url($path),
            'image' => absolute_url('/assets/img/og/og-default.jpg'),
            'imageAlt' => 'Claire KREMER, agent immobilier à Romilly-sur-Seine',
            'imageWidth' => 1200,
            'imageHeight' => 630,
            'type' => 'website',
            'noindex' => false,
            'jsonld' => [],
        ];
    }

    public static function agentId(): string
    {
        return Config::url() . '/#claire';
    }

    public static function agent(): array
    {
        $s = Content::site();
        $sector = Content::get('sector')['communes'] ?? [];
        return [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateAgent',
            '@id' => self::agentId(),
            'name' => $s['identite']['nom'] . ' — agent immobilier',
            'description' => 'Agent immobilier du réseau Joya à Romilly-sur-Seine et alentours, dans l\'immobilier depuis ' . $s['identite']['depuis'] . '. Estimation, vente et achat de maisons et appartements.',
            'url' => Config::url() . '/',
            'image' => absolute_url('/assets/img/claire/claire-buste-900.webp'),
            'logo' => absolute_url('/icon-512.png'),
            'telephone' => substr(tel_href($s['contact']['telephone']), 4),
            'email' => $s['contact']['email'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $s['agence']['adresse'],
                'postalCode' => $s['agence']['codePostal'],
                'addressLocality' => $s['agence']['ville'],
                'addressRegion' => 'Grand Est',
                'addressCountry' => 'FR',
            ],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $s['agence']['lat'], 'longitude' => $s['agence']['lng']],
            'areaServed' => array_values(array_map(
                fn ($c) => ['@type' => 'City', 'name' => $c['nom']],
                array_filter($sector, fn ($c) => $c['role'] !== 'repere')
            )),
            'memberOf' => ['@type' => 'Organization', 'name' => $s['agence']['nom'], 'url' => $s['agence']['url']],
            'sameAs' => array_column($s['reseaux'], 'url'),
            'founder' => ['@type' => 'Person', 'name' => $s['identite']['nom'], 'jobTitle' => 'Agent immobilier'],
        ];
    }

    public static function person(): array
    {
        $s = Content::site();
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            '@id' => Config::url() . '/claire#personne',
            'name' => $s['identite']['nom'],
            'jobTitle' => 'Agent immobilier',
            'image' => absolute_url('/assets/img/claire/claire-buste-900.webp'),
            'url' => absolute_url('/claire'),
            'telephone' => substr(tel_href($s['contact']['telephone']), 4),
            'worksFor' => ['@id' => self::agentId()],
            'memberOf' => ['@type' => 'Organization', 'name' => 'Joya', 'url' => 'https://www.joya.immo'],
            'knowsAbout' => ['Immobilier', 'Estimation immobilière', 'Romilly-sur-Seine'],
            'sameAs' => array_column($s['reseaux'], 'url'),
        ];
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Claire KREMER — Immobilier à Romilly-sur-Seine',
            'url' => Config::url() . '/',
            'inLanguage' => 'fr-FR',
            'publisher' => ['@id' => self::agentId()],
        ];
    }

    public static function listing(Property $p): array
    {
        $type = match ($p->d['type']) {
            'maison' => 'SingleFamilyResidence',
            'appartement' => 'Apartment',
            default => 'Place',
        };
        $entity = [
            '@type' => $type,
            'name' => $p->displayName(),
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => $p->city(), 'postalCode' => $p->d['postalCode'], 'addressCountry' => 'FR'],
        ];
        if ($type !== 'Place') {
            if ($p->d['rooms']) {
                $entity['numberOfRooms'] = $p->d['rooms'];
            }
            if ($p->d['bedrooms']) {
                $entity['numberOfBedrooms'] = $p->d['bedrooms'];
            }
            if ($p->d['surface']) {
                $entity['floorSize'] = ['@type' => 'QuantitativeValue', 'value' => $p->d['surface'], 'unitCode' => 'MTK'];
            }
        }
        $images = array_slice(array_map(fn ($i) => $i['src'], $p->images()), 0, 6);
        $desc = trim(html_entity_decode(strip_tags(str_replace('</p>', "</p>\n", (string) $p->d['description'])), ENT_QUOTES, 'UTF-8'));
        $out = [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => self::listingTitle($p),
            'url' => absolute_url($p->url()),
            'description' => mb_substr($desc, 0, 500),
            'image' => $images,
            'mainEntity' => $entity,
            'offers' => [
                '@type' => 'Offer',
                'price' => $p->d['price'],
                'priceCurrency' => 'EUR',
                'availability' => $p->isActive() ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                'offeredBy' => ['@id' => self::agentId()],
            ],
        ];
        if ($p->d['publishedAt'] ?? null) {
            $out['datePosted'] = date('Y-m-d', (int) $p->d['publishedAt']);
        }
        return $out;
    }

    public static function listingTitle(Property $p, bool $withSurface = true): string
    {
        $parts = [$p->typeLabel()];
        if ($p->d['rooms']) {
            $parts[] = $p->d['rooms'] . ' ' . pluriel((int) $p->d['rooms'], 'pièce');
        }
        if ($withSurface && $p->d['surface']) {
            $parts[] = m2($p->d['surface']);
        }
        return implode(', ', $parts) . ' à ' . $p->city();
    }

    /** @param array<int,array{0:string,1:string}> $items [nom, chemin] */
    public static function breadcrumbs(array $items): array
    {
        $list = [];
        foreach ($items as $i => [$name, $path]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => absolute_url($path)];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }
}
