<?php
declare(strict_types=1);

namespace App\Properties\Sources;

/**
 * Traduit un enregistrement Netty (format utilisé par joya.immo, et vraisemblablement
 * par l'API / la passerelle Netty) vers le schéma normalisé de Property.
 * Aucune donnée réglementaire n'est supprimée : le bloc « legal » est conservé tel quel.
 */
final class NettyMapper
{
    /** À incrémenter quand la correspondance change : les biens sont alors retraduits depuis les données brutes. */
    public const VERSION = 4;

    /** Badges factuels uniquement (les mentions promotionnelles sont ignorées). */
    private const BADGES = [15 => 'Baisse de prix', 20 => 'Nouveauté', 23 => 'Exclusivité', 24 => 'Sous offre', 1000 => 'Sous compromis', 1001 => 'Vendu'];

    private const TYPES = [
        'house' => ['maison', 'Maison'], 'appt' => ['appartement', 'Appartement'], 'land' => ['terrain', 'Terrain'],
        'parking' => ['stationnement', 'Stationnement'], 'pro' => ['local', 'Local professionnel'],
        'building' => ['immeuble', 'Immeuble'], 'business' => ['fonds', 'Fonds de commerce'],
    ];

    private array $labels;

    public function __construct(private string $baseUrl)
    {
        $this->labels = json_read(APP . '/data/netty-labels.json', []);
    }

    public function map(array $p): array
    {
        $ref = (string) ($p['prod_ref'] ?? $p['ref']);
        [$type, $typeLabel] = self::TYPES[$p['prod_type'] ?? ''] ?? ['autre', 'Bien'];
        $typeLabel = $this->subtype($p) ?? $typeLabel;
        [$name, $title] = $this->name((string) ($p['title']['fr'] ?? ''));
        $price = (int) ($p['price2'] ?? $p['pricePrimary'] ?? 0) ?: null;
        $fees = isset($p['fa']) && (int) $p['fa'] > 0 ? (int) $p['fa'] : null;
        $payer = match ((int) ($p['fa_charge'] ?? 0)) {
            1 => 'acquereur',
            2 => 'vendeur',
            default => null,
        };
        $excl = ($payer === 'acquereur' && $fees && $price) ? $price - $fees : null;
        $legal = (string) ($p['legal']['fr'] ?? '');
        $slugUrl = (string) ($p['url']['fr'] ?? '');

        $out = [
            'id' => 'netty-' . strtolower($ref),
            'source' => 'netty',
            'externalId' => (string) ($p['prod_id'] ?? $ref),
            'reference' => $ref,
            'internalReference' => $p['prod_ref_int'] ?? null,
            'name' => $name,
            'title' => $title,
            'typeLabel' => $typeLabel,
            'description' => clean_html($p['details']['fr'] ?? ''),
            'transaction' => ((int) ($p['type_offer'] ?? 1)) === 1 ? 'vente' : 'autre',
            'type' => $type,
            'price' => $price,
            'priceExcludingFees' => $excl,
            'fees' => $fees,
            'feesPayer' => $payer,
            'feesPercent' => $excl ? round($fees / $excl * 100, 2) : null,
            'notaryFees' => isset($p['notaire']) && (int) $p['notaire'] > 0 ? (int) $p['notaire'] : null,
            'city' => (string) ($p['city'] ?? ''),
            'postalCode' => (string) ($p['cp'] ?? ''),
            'surface' => $this->num($p['surface'] ?? null),
            'surfaceCarrez' => $this->num($p['surface_carrez'] ?? null),
            'landSurface' => $this->num($p['land'] ?? null),
            'rooms' => $this->int($p['rooms'] ?? null),
            'bedrooms' => $this->int($p['rooms2'] ?? null),
            'images' => $this->images($p['photos'] ?? []),
            'energy' => $this->energy($legal, $p),
            'legal' => $this->legalText($legal),
            'features' => $this->features($p, $typeLabel, $type),
            'roomsDetail' => $this->rooms($p['roomsList'] ?? []),
            'highlights' => array_values(array_filter(array_map('trim', $p['plusList'] ?? []))),
            'annexes' => array_values(array_filter(array_map(fn ($a) => trim(($a['detail'] ?? '') . (($a['surface'] ?? '') !== '' ? ' (' . $a['surface'] . ' m²)' : '')), $p['annexesList'] ?? []))),
            'badges' => $this->badges($p),
            'virtualTour' => $this->url($p['visite_virtuelle']['fr'] ?? null),
            'video' => $this->url($p['video']['fr'] ?? null),
            'sourceUrl' => $slugUrl !== '' ? $this->baseUrl . '/vente/' . $slugUrl . ',' . $ref : null,
            'publishedAt' => isset($p['time_online']) ? (int) $p['time_online'] : null,
            'sourceCreatedAt' => isset($p['time_crea']) ? (int) $p['time_crea'] : null,
            'sourceUpdatedAt' => isset($p['time_modif']) ? (int) $p['time_modif'] : null,
        ];
        $out['mapperVersion'] = self::VERSION;
        $out['slug'] = slugify($typeLabel . ($out['rooms'] ? '-' . $out['rooms'] . '-pieces' : '') . '-' . $out['city'] . '-' . $ref);
        return $out;
    }

    /** Mots en capitales qui ne sont pas des prénoms. */
    private const NOT_NAMES = ['HANGAR', 'MAISON', 'APPARTEMENT', 'TERRAIN', 'LOCAL', 'IMMEUBLE', 'PLAIN', 'PIED', 'PLAIN-PIED', 'DUPLEX',
        'LOFT', 'STUDIO', 'FERME', 'GRANGE', 'PAVILLON', 'VILLA', 'ENSEMBLE', 'BUREAU', 'BUREAUX', 'GARAGE', 'PARKING', 'BOX',
        'CENTRE', 'VILLE', 'EXCLUSIVITE', 'EXCLUSIVITÉ', 'NOUVEAU', 'NOUVEAUTE', 'NOUVEAUTÉ', 'URGENT', 'RARE', 'IDEAL', 'IDÉAL',
        'INVESTISSEUR', 'COMMERCE', 'BOUTIQUE', 'ENTREPOT', 'ENTREPÔT', 'CHATEAU', 'CHÂTEAU', 'MOULIN', 'CORPS', 'LONGERE', 'LONGÈRE'];

    /**
     * Claire nomme la plupart de ses biens : « LOUNA, maison 2 chambres »,
     * « MAXIME Appartement 3 pièces », « Découvrez CAREN 3 chambres ».
     * → ["Louna", "maison 2 chambres"]
     */
    private function name(string $title): array
    {
        $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode($title, ENT_QUOTES, 'UTF-8')));
        if (preg_match('/^(?:Découvrez\s+)?([\p{Lu}][\p{Lu}\-]{2,24})(?=[\s,:–-]|$)\s*[,:–-]?\s*(.*)$/u', $title, $m)
            && !in_array($m[1], self::NOT_NAMES, true)) {
            $rest = trim($m[2], " ,:–-");
            return [prenom_case($m[1]), $rest !== '' ? mb_strtoupper(mb_substr($rest, 0, 1)) . mb_substr($rest, 1) : $rest];
        }
        return [null, $title];
    }

    /** « Maison mitoyenne 2 côtés à vendre, 3 pièces… » → « Maison mitoyenne 2 côtés ». */
    private function subtype(array $p): ?string
    {
        $auto = (string) ($p['title_auto'] ?? '');
        if (preg_match('/^(.+?)\s+à vendre/u', $auto, $m)) {
            $s = trim($m[1]);
            $s = preg_replace('/^Maison maison/u', 'Maison', $s);
            $s = preg_replace('/^Immobilier pro\s+/u', '', $s);
            return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
        }
        return null;
    }

    private function images(array $photos): array
    {
        $out = [];
        foreach ($photos as $url) {
            if (!is_string($url) || !preg_match('#^https://#', $url)) {
                continue;
            }
            $out[] = [
                'src' => $url,
                'large' => preg_replace('/_original\.(jpe?g|png|webp)$/i', '_l.$1', $url),
                'small' => preg_replace('/_original\.(jpe?g|png|webp)$/i', '_s.$1', $url),
            ];
        }
        return $out;
    }

    private function energy(string $legal, array $p): ?array
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $legal)), ENT_QUOTES, 'UTF-8');
        $e = [
            'dpe' => preg_match('/Classe énergie\s*:?\s*([A-G])\b/u', $text, $m) ? $m[1] : null,
            'ges' => preg_match('/Classe climat\s*:?\s*([A-G])\b/u', $text, $m) ? $m[1] : null,
            'costMin' => null, 'costMax' => null, 'costYears' => null,
            'excessive' => (bool) preg_match('/consommation énergétique excessive/u', $text),
            'dpeImage' => $p['image_dpe'] ?? null,
            'gesImage' => $p['image_ges'] ?? null,
            'status' => null,
        ];
        if (preg_match('/entre\s+([\d\s.,]+?)\s*(?:€\s*)?et\s+([\d\s.,]+?)\s*€/u', $text, $m)) {
            $e['costMin'] = (int) round((float) str_replace([' ', ','], ['', '.'], $m[1]));
            $e['costMax'] = (int) round((float) str_replace([' ', ','], ['', '.'], $m[2]));
        }
        if (preg_match('/(?:sur les années|de l\'année)\s+([0-9][0-9 ,et]*[0-9])/u', $text, $m)) {
            $e['costYears'] = trim($m[1]);
        }
        if (preg_match('/(DPE vierge|DPE non (?:soumis|requis|réalisé)|non soumis au DPE|DPE en cours)/iu', $text, $m)) {
            $e['status'] = $m[1];
        }
        if (!$e['dpe'] && !$e['ges'] && !$e['status'] && !$e['dpeImage']) {
            return null;
        }
        return $e;
    }

    /** Texte réglementaire conservé intégralement (simple nettoyage HTML). */
    private function legalText(string $legal): string
    {
        return clean_html($legal);
    }

    private function features(array $p, string $typeLabel, string $type): array
    {
        $f = [];
        $add = function (string $label, $value) use (&$f) {
            if ($value !== null && $value !== '' && $value !== false) {
                $f[] = [$label, (string) $value];
            }
        };
        // Les libellés Netty écrivent « A rafraîchir » : on rétablit l'accent.
        $lab = fn (string $group, $code) => isset($this->labels[$group][(string) $code])
            ? preg_replace('/^A /u', 'À ', $this->labels[$group][(string) $code])
            : null;

        $add('Type', $typeLabel);
        $add($type === 'local' ? 'Surface' : 'Surface habitable', ($p['surface'] ?? 0) > 0 ? m2((float) $p['surface']) : null);
        if ($type === 'appartement' && ($p['surface_carrez'] ?? 0) > 0) {
            $add('Surface loi Carrez', m2((float) $p['surface_carrez']));
        }
        $add('Terrain', ($p['land'] ?? 0) > 0 ? m2((float) $p['land']) : null);
        $add('Pièces', ($p['rooms'] ?? 0) > 0 ? $p['rooms'] : null);
        $add('Chambres', ($p['rooms2'] ?? 0) > 0 ? $p['rooms2'] : null);
        $add('Séjour', ($p['livingroom'] ?? 0) > 0 ? m2((float) $p['livingroom']) : null);
        $add('Salles de bains', ($p['sdb'] ?? 0) > 0 ? $p['sdb'] : null);
        $add('Salles d\'eau', ($p['sde'] ?? 0) > 0 ? $p['sde'] : null);
        $add('WC', ($p['wc'] ?? 0) > 0 ? $p['wc'] : null);
        $add('Niveaux', ($p['levels'] ?? 0) > 0 ? $p['levels'] : null);
        if ($type === 'appartement' && isset($p['floor']) && $p['floor'] !== null) {
            $add('Étage', (int) $p['floor'] === 0 ? 'Rez-de-chaussée' : $p['floor'] . ((int) $p['floor'] === 1 ? 'er' : 'e') . ' étage');
            $add('Ascenseur', ($p['lift'] ?? 0) == 1 ? 'Oui' : null);
        }
        $kitchen = array_filter([$lab('kitchen', $p['kitchen'] ?? ''), $lab('kitchen_type', $p['kitchen_type'] ?? '')]);
        $add('Cuisine', $kitchen ? ucfirst_u(mb_strtolower(implode(', ', $kitchen))) : null);
        $heat = array_filter(array_map(fn ($c) => $lab('heat', $c), (array) ($p['heat'] ?? [])));
        $heatType = $lab('heat_type', $p['heat_type'] ?? '');
        $add('Chauffage', $heat ? implode(', ', $heat) . ($heatType ? ', ' . mb_strtolower($heatType) : '') : null);
        $add('État', $lab('works', $p['works'] ?? ''));
        $add('Exposition', $lab('exposition', $p['exposition'] ?? ''));
        $view = $lab('view', $p['view'] ?? '');
        $add('Vue', $view && $view !== 'Aucune' ? $view : null);
        $add('Menuiseries', $lab('doors_type', $p['doors_type'] ?? ''));
        $add('Assainissement', $lab('water', $p['water'] ?? ''));
        $add('Toiture', isset($p['roof']['fr']) && $p['roof']['fr'] !== '0' ? ucfirst_u((string) $p['roof']['fr']) : null);
        $add('Isolation', isset($p['isolation']['fr']) && $p['isolation']['fr'] !== '0' ? ucfirst_u((string) $p['isolation']['fr']) : null);
        $add('Jardin', ($p['garden'] ?? 0) == 1 ? 'Oui' : null);
        $add('Grenier', ($p['attic'] ?? 0) == 1 ? 'Oui' : null);
        $add('Cave', ($p['cave'] ?? 0) == 1 ? 'Oui' : null);
        $add('Piscine', ($p['pool'] ?? 0) == 1 ? 'Oui' : null);
        $park = [];
        if (($p['park_int'] ?? 0) > 0) {
            $park[] = $p['park_int'] . ' ' . pluriel((int) $p['park_int'], 'place') . ' intérieure' . ((int) $p['park_int'] > 1 ? 's' : '');
        }
        if (($p['park_ext'] ?? 0) > 0) {
            $park[] = $p['park_ext'] . ' ' . pluriel((int) $p['park_ext'], 'place') . ' extérieure' . ((int) $p['park_ext'] > 1 ? 's' : '');
        }
        $add('Stationnement', $park ? implode(', ', $park) : null);
        $add('Année de construction', ($p['year'] ?? 0) > 1000 ? $p['year'] : null);
        $mbl = (int) ($p['mbl'] ?? 0);
        $add('Ameublement', $mbl > 1 ? $lab('mbl', $mbl) : null);
        return $f;
    }

    private function rooms(array $list): array
    {
        $out = [];
        foreach ($list as $r) {
            $level = (int) ($r['level'] ?? 0);
            $out[] = [
                'label' => trim((string) ($r['detail'] ?? '')),
                'surface' => ($r['surface'] ?? '') !== '' ? (float) str_replace(',', '.', (string) $r['surface']) : null,
                'level' => match (true) {
                    $level < 0 => 'Sous-sol',
                    $level === 0 => 'Rez-de-chaussée',
                    $level === 1 => '1er étage',
                    default => $level . 'e étage',
                },
            ];
        }
        return array_values(array_filter($out, fn ($r) => $r['label'] !== ''));
    }

    private function badges(array $p): array
    {
        $codes = [];
        $raw = $p['promo_list'] ?? null;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [$raw];
        }
        foreach ((array) $raw as $c) {
            $codes[] = (int) $c;
        }
        if (isset($p['promo'])) {
            $codes[] = (int) $p['promo'];
        }
        $out = [];
        foreach (array_unique($codes) as $c) {
            if (isset(self::BADGES[$c])) {
                $out[] = self::BADGES[$c];
            }
        }
        return $out;
    }

    private function num(mixed $v): ?float
    {
        $v = is_string($v) ? (float) str_replace(',', '.', $v) : (float) ($v ?? 0);
        return $v > 0 ? $v : null;
    }

    private function int(mixed $v): ?int
    {
        $v = (int) ($v ?? 0);
        return $v > 0 ? $v : null;
    }

    private function url(?string $u): ?string
    {
        $u = trim((string) $u);
        return preg_match('#^https://#', $u) ? $u : null;
    }
}
