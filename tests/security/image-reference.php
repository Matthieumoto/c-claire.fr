<?php
// php tests/security/image-reference.php : référence de bien utilisée comme chemin de dossier.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\Properties\ImagePipeline;

foreach (['../../app/src', '..', 'a/b', 'a\\b', '', str_repeat('a', 41), "ab\0c", '.'] as $bad) {
    check('référence refusée : ' . json_encode($bad), ImagePipeline::safeRef($bad) === null);
}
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
