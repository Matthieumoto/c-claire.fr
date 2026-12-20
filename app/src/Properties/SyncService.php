<?php
declare(strict_types=1);

namespace App\Properties;

use App\Config;
use App\Properties\Sources\JsonFeedSource;
use App\Properties\Sources\NettyPublicPagesSource;
use App\Properties\Sources\PropertySource;

/**
 * Source → normalisation → cache local (storage/properties/index.json) → site.
 * Le site ne contacte jamais Joya pendant une visite : il lit uniquement ce cache.
 */
final class SyncService
{
    public const INDEX = STORAGE . '/properties/index.json';
    public const STATE = STORAGE . '/properties/sync-state.json';
    private const KEEP_INACTIVE_DAYS = 90;

    /** @var callable */
    private $log;

    public function __construct(?callable $log = null)
    {
        $this->log = $log ?? static fn (string $m) => log_line('sync', $m);
    }

    public static function source(): ?PropertySource
    {
        return match (Config::get('PROPERTY_SOURCE', 'none')) {
            'netty_public' => new NettyPublicPagesSource(),
            'json_feed' => new JsonFeedSource(),
            default => null,
        };
    }

    public static function state(): array
    {
        return json_read(self::STATE, []);
    }

    public function run(int $imageBudgetSeconds = 120): array
    {
        $lock = fopen(STORAGE . '/properties/.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return ['status' => 'busy'];
        }
        $state = self::state();
        $state['lastRunAt'] = time();
        try {
            $source = self::source();
            if (!$source) {
                $state['status'] = 'disabled';
                json_write(self::STATE, $state);
                return ['status' => 'disabled'];
            }
            $index = json_read(self::INDEX, ['meta' => [], 'items' => []]);
            $items = $index['items'] ?? [];
            $previous = array_filter($items, fn ($p) => $p['active'] ?? false);

            ($this->log)('début de synchronisation (' . $source->name() . ')');
            $fresh = $source->fetchAll($previous, $this->log);
            $now = time();

            // Protection : une source qui renvoie soudain 0 bien alors que le cache en contient
            // plusieurs doit le confirmer deux fois avant que les biens soient désactivés.
            if (count($fresh) === 0 && count($previous) >= 3) {
                $state['emptyStreak'] = ($state['emptyStreak'] ?? 0) + 1;
                if ($state['emptyStreak'] < 2) {
                    throw new \RuntimeException('La source ne renvoie aucun bien : en attente de confirmation au prochain passage.');
                }
            } else {
                $state['emptyStreak'] = 0;
            }

            $seen = [];
            $stats = ['ajoutes' => 0, 'modifies' => 0, 'desactives' => 0, 'reactives' => 0, 'supprimes' => 0];
            foreach ($fresh as $p) {
                $ref = (string) $p['reference'];
                if (ImagePipeline::safeRef($ref) === null) {
                    ($this->log)('bien ignoré : référence invalide');
                    continue;
                }
                $seen[$ref] = true;
                $hash = md5(json_encode(array_diff_key($p, array_flip(['images', 'createdAt', 'updatedAt', 'syncedAt', 'active', 'deactivatedAt', 'hash']))) . json_encode(array_column($p['images'] ?? [], 'src')));
                $old = $items[$ref] ?? null;
                if ($old) {
                    if (!($old['active'] ?? false)) {
                        $stats['reactives']++;
                    }
                    if (($old['hash'] ?? '') !== $hash) {
                        $stats['modifies']++;
                        $p['updatedAt'] = $now;
                        // On conserve les variantes d'images déjà produites pour les photos inchangées.
                        $p['images'] = ImagePipeline::carryOver($old['images'] ?? [], $p['images'] ?? []);
                    } else {
                        $p['images'] = $old['images'] ?? $p['images'];
                        $p['updatedAt'] = $old['updatedAt'] ?? $now;
                    }
                    $p['createdAt'] = $old['createdAt'] ?? $now;
                } else {
                    $stats['ajoutes']++;
                    $p['createdAt'] = $now;
                    $p['updatedAt'] = $now;
                }
                $p['hash'] = $hash;
                $p['active'] = true;
                $p['deactivatedAt'] = null;
                $p['syncedAt'] = $now;
                $items[$ref] = $p;
            }
            foreach ($items as $ref => $p) {
                if (isset($seen[$ref])) {
                    continue;
                }
                if ($p['active'] ?? false) {
                    $items[$ref]['active'] = false;
                    $items[$ref]['deactivatedAt'] = $now;
                    $stats['desactives']++;
                } elseif (($p['deactivatedAt'] ?? $now) < $now - self::KEEP_INACTIVE_DAYS * 86400) {
                    ImagePipeline::remove($ref);
                    unset($items[$ref]);
                    $stats['supprimes']++;
                }
            }

            if (Config::get('PROPERTY_IMAGES', 'remote') === 'local') {
                $pipeline = new ImagePipeline($this->log);
                $items = $pipeline->process($items, $imageBudgetSeconds);
            }

            json_write(self::INDEX, [
                'meta' => [
                    'source' => $source->name(),
                    'env' => Config::get('APP_ENV', 'production'),
                    'syncedAt' => $now,
                    'authorization' => Config::get('JOYA_AUTHORIZATION', ''),
                ],
                'items' => $items,
            ]);
            $state['status'] = 'ok';
            $state['lastSuccessAt'] = $now;
            $state['lastStats'] = $stats;
            $state['activeCount'] = count(array_filter($items, fn ($p) => $p['active']));
            $state['error'] = null;
            $state['failures'] = 0;
            ($this->log)('terminé', $stats);
            return ['status' => 'ok'] + $stats;
        } catch (\Throwable $e) {
            $state['status'] = 'error';
            $state['error'] = $e->getMessage();
            $state['failures'] = ($state['failures'] ?? 0) + 1;
            ($this->log)('erreur : ' . $e->getMessage());
            return ['status' => 'error', 'error' => $e->getMessage()];
        } finally {
            json_write(self::STATE, $state);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
