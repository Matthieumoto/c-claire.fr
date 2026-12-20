<?php
// php tests/security/image-reference.php : référence de bien utilisée comme chemin de dossier.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Properties\ImagePipeline;

foreach (['../../app/src', '..', 'a/b', 'a\\b', '', str_repeat('a', 41), "ab\0c", '.', "ab\n", 'é/../x'] as $odd) {
    $dir = ImagePipeline::safeRef($odd);
    check('nom de dossier sûr pour ' . json_encode($odd), (bool) preg_match('/\A[a-z0-9_-]{1,41}\z/', $dir) && !in_array($dir, ['', '.', '..'], true));
    check('nom dérivé (suffixe de hash) pour ' . json_encode($odd), (bool) preg_match('/-[0-9a-f]{8}\z/', $dir));
}
check('"ab\n" ne se confond pas avec "ab"', ImagePipeline::safeRef("ab\n") !== ImagePipeline::safeRef('ab'));
check('deux références différentes, deux dossiers', ImagePipeline::safeRef('a/b') !== ImagePipeline::safeRef('ab'));
check('référence valide mise en minuscules', ImagePipeline::safeRef('AB-12_c') === 'ab-12_c');

$media = PUBLIC_DIR . '/media';
$decoy = $media . '/decoy-' . bin2hex(random_bytes(4));
mkdir($decoy . '/sub', 0775, true);
file_put_contents($decoy . '/victime.txt', 'x');
@mkdir($media . '/biens', 0775, true);
ImagePipeline::remove('../decoy-' . basename($decoy));
check('remove() avec ../ ne supprime rien hors de media/biens', is_file($decoy . '/victime.txt'));

$ok = $media . '/biens/ref-test-' . bin2hex(random_bytes(3));
mkdir($ok);
file_put_contents($ok . '/a.webp', 'x');
ImagePipeline::remove(basename($ok));
check('remove() supprime le dossier d\'une référence valide', !is_dir($ok));

unlink($decoy . '/victime.txt');
rmdir($decoy . '/sub');
rmdir($decoy);
finish();
