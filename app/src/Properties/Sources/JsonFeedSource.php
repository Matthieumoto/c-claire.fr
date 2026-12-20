<?php
declare(strict_types=1);

namespace App\Properties\Sources;

use App\Config;
use App\Properties\HttpClient;
use App\Properties\ImagePipeline;

/**
 * Flux officiel (recommandé). Deux formats acceptés :
 *  - { "properties": [ {…schéma normalisé…} ] }  — contrat d'intégration documenté dans docs/03
 *  - { "products": [ {…enregistrements Netty…} ] } — export / API Netty, traduits par NettyMapper
 */
final class JsonFeedSource implements PropertySource
{
    public function name(): string
    {
        return 'json_feed';
    }

    public function fetchAll(array $previous, ?callable $log = null): array
    {
        $url = (string) Config::get('FEED_URL', '');
        if ($url === '') {
            throw new \RuntimeException('FEED_URL non renseignée.');
        }
        $headers = ['Accept: application/json'];
        if ($token = Config::get('FEED_TOKEN')) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        [$status, $body] = HttpClient::get($url, $headers, 40);
        if ($status !== 200) {
            throw new \RuntimeException('Flux : HTTP ' . $status);
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Flux : JSON invalide');
        }
        if (isset($data['products']) && is_array($data['products'])) {
            $mapper = new NettyMapper(rtrim(Config::get('NETTY_BASE_URL', 'https://www.joya.immo'), '/'));
            $mapped = array_map([$mapper, 'map'], array_filter($data['products'], 'is_array'));
            return array_values(array_filter($mapped, fn ($m) => ImagePipeline::safeRef((string) $m['reference']) !== null));
        }
        if (!isset($data['properties']) || !is_array($data['properties'])) {
            throw new \RuntimeException('Flux : clé « properties » absente');
        }
        $out = [];
        foreach ($data['properties'] as $p) {
            foreach (['reference', 'city', 'type', 'slug'] as $required) {
                if (empty($p[$required])) {
                    throw new \RuntimeException('Flux : champ « ' . $required . ' » manquant');
                }
            }
            if (ImagePipeline::safeRef((string) $p['reference']) === null) {
                if ($log) {
                    $log('bien ignoré : référence invalide');
                }
                continue;
            }
            foreach (['sourceUrl', 'virtualTour', 'video'] as $k) {
                $p[$k] = http_url($p[$k] ?? null) ?: null;
            }
            $images = [];
            foreach ((array) ($p['images'] ?? []) as $img) {
                $img = is_array($img) ? $img : ['src' => $img];
                $src = http_url($img['src'] ?? null);
                if ($src === '') {
                    continue;
                }
                $img['src'] = $src;
                foreach (['large', 'small'] as $k) {
                    if (isset($img[$k])) {
                        $img[$k] = http_url($img[$k]) ?: $src;
                    }
                }
                $images[] = $img;
            }
            $p['images'] = $images;
            $p['source'] ??= 'feed';
            $p['id'] ??= 'feed-' . strtolower((string) $p['reference']);
            $p['description'] = clean_html($p['description'] ?? '');
            $p['legal'] = clean_html($p['legal'] ?? '');
            $out[] = $p;
        }
        if ($log) {
            $log(count($out) . ' biens lus dans le flux');
        }
        return $out;
    }
}
