<?php
// php tests/security/lead-ack-mail.php : l'accusé de réception ne reprend aucun texte libre.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

use App\View;

$lead = ['id' => 'abc123', 'data' => [
    'prenom' => 'HttpsPhishingPrenom', 'nom' => 'NomHostile', 'commune' => 'CommuneHostile http://evil.example',
    'bienRef' => 'RefHostile', 'projet' => 'vendre', 'typeBien' => 'maison', 'contactPrefere' => 'email',
    'message' => 'MessageHostile', 'email' => 'victime@example.org',
]];
$site = App\Content::site();
foreach (['emails/lead-ack-html', 'emails/lead-ack-text'] as $tpl) {
    $out = View::partial($tpl, ['lead' => $lead, 'site' => $site]);
    check("$tpl rendu non vide", strlen($out) > 100);
    foreach (['PhishingPrenom', 'NomHostile', 'CommuneHostile', 'evil.example', 'RefHostile', 'MessageHostile'] as $leak) {
        check("$tpl ne contient pas « $leak »", !str_contains($out, $leak));
    }
}
finish();
