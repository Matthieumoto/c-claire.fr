<?php
declare(strict_types=1);

namespace App\Properties;

/**
 * Mode PROPERTY_IMAGES=local : télécharge les photos des biens et produit des variantes
 * WebP (+ AVIF si GD le permet) en 480 / 960 / 1600 px dans public/media/biens/{ref}/.
 * Traitement incrémental avec budget de temps : ce qui n'est pas fini l'est au passage suivant.
 */
final class ImagePipeline
{
    public const WIDTHS = [480, 960, 1600];
    private const DIR = PUBLIC_DIR . '/media/biens';
    private const MAX_PER_PROPERTY = 40;

    /** @var callable */
    private $log;

    public function __construct(?callable $log = null)
    {
        $this->log = $log ?? static fn () => null;
    }

    /** Référence utilisable comme nom de dossier (minuscules), ou null si elle sort de la liste blanche. */
    public static function safeRef(string $ref): ?string
    {
        return preg_match('/^[A-Za-z0-9_-]{1,40}$/', $ref) ? strtolower($ref) : null;
    }

    public static function available(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagewebp');
    }

    public function process(array $items, int $budgetSeconds): array
    {
        if (!self::available()) {
            ($this->log)('GD/WebP indisponible : images servies depuis la source');
            return $items;
        }
        $deadline = time() + $budgetSeconds;
        $avif = function_exists('imageavif');
        foreach ($items as $ref => &$p) {
            if (!($p['active'] ?? false)) {
                continue;
            }
            $safe = self::safeRef((string) $ref);
            if ($safe === null) {
                ($this->log)('référence refusée pour les images : ' . substr((string) $ref, 0, 60));
                continue;
            }
            $dir = self::DIR . '/' . $safe;
            foreach ($p['images'] as $i => &$img) {
                if ($i >= self::MAX_PER_PROPERTY || time() > $deadline) {
                    break 2;
                }
                if (!empty($img['variants'])) {
                    continue;
                }
                $key = substr(md5($img['src']), 0, 10);
                $tmp = STORAGE . '/cache/' . $key . '.src';
                if (!HttpClient::download($img['src'], $tmp)) {
                    continue;
                }
                $im = @imagecreatefromstring((string) file_get_contents($tmp));
                @unlink($tmp);
                if (!$im) {
                    continue;
                }
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $w0 = imagesx($im);
                $h0 = imagesy($im);
                $variants = ['w' => $w0, 'h' => $h0, 'webp' => [], 'avif' => []];
                foreach (self::WIDTHS as $w) {
                    if ($w > $w0 && $w !== self::WIDTHS[0]) {
                        continue;
                    }
                    $tw = min($w, $w0);
                    $th = (int) round($h0 * $tw / $w0);
                    $dst = imagecreatetruecolor($tw, $th);
                    imagecopyresampled($dst, $im, 0, 0, 0, 0, $tw, $th, $w0, $h0);
                    $base = $dir . '/' . $key . '-' . $tw;
                    imagewebp($dst, $base . '.webp', 74);
                    $variants['webp'][$tw] = '/media/biens/' . $safe . '/' . $key . '-' . $tw . '.webp';
                    if ($avif && @imageavif($dst, $base . '.avif', 52, 6)) {
                        $variants['avif'][$tw] = '/media/biens/' . $safe . '/' . $key . '-' . $tw . '.avif';
                    }
                    imagedestroy($dst);
                }
                imagedestroy($im);
                $img['variants'] = $variants;
            }
            unset($img);
        }
        unset($p);
        return $items;
    }

    /** Reprend les variantes déjà calculées pour les photos identiques. */
    public static function carryOver(array $old, array $new): array
    {
        $bySrc = [];
        foreach ($old as $img) {
            if (!empty($img['variants'])) {
                $bySrc[$img['src']] = $img['variants'];
            }
        }
        foreach ($new as &$img) {
            if (isset($bySrc[$img['src']])) {
                $img['variants'] = $bySrc[$img['src']];
            }
        }
        return $new;
    }

    public static function remove(string $ref): void
    {
        $safe = self::safeRef($ref);
        if ($safe === null) {
            return;
        }
        $dir = self::DIR . '/' . $safe;
        $base = realpath(self::DIR);
        $real = is_dir($dir) ? realpath($dir) : false;
        if ($base !== false && $real !== false && dirname($real) === $base) {
            foreach (glob($real . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($real);
        }
    }
}
