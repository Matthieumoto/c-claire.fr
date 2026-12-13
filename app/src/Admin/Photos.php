<?php
declare(strict_types=1);

namespace App\Admin;

/**
 * Remplacement des photos du site par Claire (hero, portrait, vignette).
 * L'image envoyée est recadrée au bon format puis déclinée en AVIF / WebP / JPEG.
 * La correspondance est stockée dans storage/content/media.json (lue par picture()).
 */
final class Photos
{
    public const SLOTS = [
        'hero' => ['stem' => 'lieux/romilly-villa', 'label' => 'Photo d\'accueil (Romilly)', 'ratio' => 0.8, 'widths' => [480, 720, 960, 1280, 1600], 'alpha' => false, 'anchor' => 0.35,
            'aide' => 'Format vertical de préférence. Une rue, une façade, un lieu de Romilly. Au moins 1 600 px de large.'],
        'portrait' => ['stem' => 'claire/claire-buste', 'label' => 'Portrait de Claire', 'ratio' => 0.8, 'widths' => [400, 640, 900, 1200], 'alpha' => true, 'anchor' => 0.0,
            'aide' => 'Idéalement un PNG détouré (fond transparent), cadré de la tête à mi-cuisse. Au moins 1 200 px de large.'],
        'avatar' => ['stem' => 'claire/claire-avatar', 'label' => 'Vignette de Claire', 'ratio' => 1.0, 'widths' => [96, 192, 288], 'alpha' => false, 'anchor' => 0.1,
            'aide' => 'Visage cadré serré. Au moins 300 × 300 px.'],
    ];
    private const MAP = STORAGE . '/content/media.json';
    private const DIR = PUBLIC_DIR . '/media/site';

    public static function available(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagewebp');
    }

    public static function replace(string $slot, array $file): void
    {
        $cfg = self::SLOTS[$slot] ?? throw new \RuntimeException('Emplacement inconnu.');
        if (!self::available()) {
            throw new \RuntimeException('Le serveur ne permet pas de traiter les images (extension GD absente).');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Aucun fichier reçu, ou fichier trop lourd.');
        }
        if ($file['size'] > 15 * 1024 * 1024) {
            throw new \RuntimeException('Fichier trop lourd (15 Mo maximum).');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new \RuntimeException('Format non accepté : envoyez un JPEG, un PNG ou un WebP.');
        }
        $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if (!$src) {
            throw new \RuntimeException('Image illisible.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < $cfg['widths'][1]) {
            throw new \RuntimeException('Image trop petite (au moins ' . $cfg['widths'][1] . ' px de large).');
        }
        // Recadrage au ratio voulu (largeur / hauteur)
        if ($w / $h > $cfg['ratio']) {
            $cw = (int) round($h * $cfg['ratio']);
            $ch = $h;
            $cx = (int) round(($w - $cw) / 2);
            $cy = 0;
        } else {
            $cw = $w;
            $ch = (int) round($w / $cfg['ratio']);
            $cx = 0;
            $cy = (int) round(($h - $ch) * $cfg['anchor']);
        }
        if (!is_dir(self::DIR)) {
            mkdir(self::DIR, 0775, true);
        }
        $name = $slot . '-' . date('YmdHis');
        $alpha = $cfg['alpha'] && $mime !== 'image/jpeg';
        foreach ($cfg['widths'] as $tw) {
            $tw = min($tw, $cw);
            $th = (int) round($ch * $tw / $cw);
            $dst = imagecreatetruecolor($tw, $th);
            if ($alpha) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            }
            imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $tw, $th, $cw, $ch);
            $base = self::DIR . '/' . $name . '-' . $tw;
            imagewebp($dst, $base . '.webp', 76);
            if (function_exists('imageavif')) {
                @imageavif($dst, $base . '.avif', 55, 6);
            }
            if (!$alpha) {
                imagejpeg($dst, $base . '.jpg', 80);
            }
            imagedestroy($dst);
        }
        imagedestroy($src);
        $map = json_read(self::MAP, []);
        self::cleanup($map[$cfg['stem']] ?? null);
        $map[$cfg['stem']] = 'media/site/' . $name;
        json_write(self::MAP, $map);
    }

    public static function restore(string $slot): void
    {
        $cfg = self::SLOTS[$slot] ?? throw new \RuntimeException('Emplacement inconnu.');
        $map = json_read(self::MAP, []);
        self::cleanup($map[$cfg['stem']] ?? null);
        unset($map[$cfg['stem']]);
        json_write(self::MAP, $map);
    }

    private static function cleanup(?string $prefix): void
    {
        if ($prefix && str_starts_with($prefix, 'media/site/')) {
            foreach (glob(PUBLIC_DIR . '/' . $prefix . '-*') ?: [] as $f) {
                @unlink($f);
            }
        }
    }
}
