<?php
declare(strict_types=1);

namespace App\Properties\Sources;

use App\Config;
use App\Properties\HttpClient;

/**
 * Lit les biens de Claire depuis les pages publiques de joya.immo (site Netty).
 *
 * ⚠ CADRE JURIDIQUE — à lire avant activation
 * Les mentions légales de joya.immo réservent la reproduction des contenus (textes, photos)
 * à une « autorisation expresse ». Ce connecteur ne s'exécute donc en production que si
 * JOYA_AUTHORIZATION (référence de l'accord écrit de Joya) est renseigné dans .env.
 * La voie à privilégier reste un flux officiel Netty (JsonFeedSource / API).
 *
 * Fonctionnement : les pages Netty contiennent les données de rendu dans
 * window._TEMPLATE_DATA (JSON encodé en base64). Aucune protection n'est contournée :
 * mêmes pages que pour un visiteur, user-agent identifiable, Crawl-delay du robots.txt
 * respecté, et seules les fiches nouvelles ou modifiées sont relues.
 */
final class NettyPublicPagesSource implements PropertySource
{
    private string $base;
    private string $listUrl;
    private int $nego;
    private int $delay;
    private NettyMapper $mapper;

    public function __construct()
    {
        $this->base = rtrim(Config::get('NETTY_BASE_URL', 'https://www.joya.immo'), '/');
        $this->listUrl = Config::get('NETTY_LIST_URL', $this->base . '/vente?nego=510');
        $this->nego = (int) Config::get('NETTY_NEGO_ID', '510');
        $this->delay = max(5, (int) Config::get('NETTY_CRAWL_DELAY', '5'));
        $this->mapper = new NettyMapper($this->base);
    }

    public function name(): string
    {
        return 'netty_public';
    }

    public static function authorized(): bool
    {
        return trim((string) Config::get('JOYA_AUTHORIZATION', '')) !== '' || !Config::isProduction();
    }

    public function fetchAll(array $previous, ?callable $log = null): array
    {
        if (!self::authorized()) {
            throw new \RuntimeException('Source « pages publiques Joya » non autorisée : renseigner JOYA_AUTHORIZATION dans .env après accord écrit de Joya.');
        }
        $log ??= static fn () => null;

        // 1. Pages de liste (10 biens par page).
        $summaries = [];
        $expected = null;
        $first = true;
        for ($page = 1; $page <= 20; $page++) {
            if (!$first) {
                sleep($this->delay);
            }
            $first = false;
            $url = $this->listUrl . (str_contains($this->listUrl, '?') ? '&' : '?') . 'page=' . $page;
            $data = $this->templateData($url);
            $expected ??= (int) ($data['prodCount'] ?? 0);
            $ids = $data['prodResults']['search'] ?? reset($data['prodResults']) ?: [];
            foreach ($ids as $ref) {
                if (isset($data['prodId'][$ref])) {
                    $summaries[$ref] = $data['prodId'][$ref];
                }
            }
            $log('liste page ' . $page . ' : ' . count($ids) . ' biens');
            if (count($ids) === 0 || count($summaries) >= $expected) {
                break;
            }
        }
        if ($expected === null || count($summaries) !== $expected) {
            throw new \RuntimeException(sprintf('Liste incomplète (%d lus / %d annoncés) : synchronisation interrompue.', count($summaries), (int) $expected));
        }

        // 2. Fiches détaillées : uniquement si nouvelles ou modifiées.
        $out = [];
        foreach ($summaries as $ref => $summary) {
            if ((int) ($summary['nego'] ?? 0) !== $this->nego) {
                continue;
            }
            $prev = $previous[$ref] ?? null;
            $modified = (int) ($summary['time_modif'] ?? 0);
            $rawFile = STORAGE . '/properties/raw/' . preg_replace('/[^A-Za-z0-9]/', '', (string) $ref) . '.json';
            if ($prev && ($prev['sourceUpdatedAt'] ?? null) === $modified && !empty($prev['legal'])) {
                if (($prev['mapperVersion'] ?? 0) === NettyMapper::VERSION) {
                    $out[] = $prev;
                    continue;
                }
                $raw = json_read($rawFile, null);
                if ($raw && (int) ($raw['time_modif'] ?? 0) === $modified) {
                    $out[] = $this->mapper->map($raw);
                    continue;
                }
            }
            sleep($this->delay);
            $slug = $summary['url']['fr'] ?? null;
            if (!$slug) {
                throw new \RuntimeException('URL de fiche manquante pour ' . $ref);
            }
            $data = $this->templateData($this->base . '/vente/' . $slug . ',' . $ref);
            $detail = $data['prodId'][$ref] ?? null;
            if (!$detail) {
                throw new \RuntimeException('Fiche illisible : ' . $ref);
            }
            json_write($rawFile, $detail);
            $out[] = $this->mapper->map($detail);
            $log('fiche ' . $ref . ' lue');
        }
        return $out;
    }

    private function templateData(string $url): array
    {
        [$status, $html] = HttpClient::get($url, ['Accept: text/html', 'Accept-Language: fr-FR,fr;q=0.9']);
        if ($status !== 200) {
            throw new \RuntimeException('HTTP ' . $status . ' sur ' . $url);
        }
        if (!preg_match('/window\._TEMPLATE_DATA\s*=\s*JSON\.parse\(b64_to_utf8\("([A-Za-z0-9+\/=]+)"\)\)/', $html, $m)) {
            throw new \RuntimeException('Structure de page inattendue (données absentes) : ' . $url);
        }
        $data = json_decode((string) base64_decode($m[1], true), true);
        if (!is_array($data) || !isset($data['prodId'])) {
            throw new \RuntimeException('Données illisibles : ' . $url);
        }
        return $data;
    }
}
