<?php
$rows = include __DIR__ . '/_fields.php';
$d = $lead['data'];
$ts = strtotime($lead['createdAt']);
echo "Nouvelle demande C-Claire\n";
echo 'Demande n° ' . $lead['id'] . ' — ' . date('d/m/Y', $ts) . ' à ' . date('H:i', $ts) . "\n\n";
foreach ($rows as [$label, $value]) {
    echo $label . " :\n" . $value . "\n\n";
}
echo "──────────\n";
echo 'Prospection par e-mail : ' . (($d['consentEmail'] ?? false) ? 'accord donné' : 'non') . "\n";
echo 'Prospection par téléphone : ' . (($d['consentTel'] ?? false) ? 'accord donné (valable 1 an)' : 'non — rappel uniquement pour cette demande') . "\n";
if (!empty($d['origine'])) {
    echo 'Envoyée depuis : ' . App\Config::url() . $d['origine'] . "\n";
}
echo "\nRépondre à cet e-mail écrit directement à " . trim($d['prenom'] . ' ' . $d['nom']) . ".\n";
