<?php
/** Construit la liste ordonnée [libellé, valeur] d'une demande (partagée texte / HTML). */
use App\Leads\LeadValidator as V;

$d = $lead['data'];
$fmt = static fn ($n, $unit = '') => $n === null ? null : nombre($n) . $unit;
$rows = [];
$rows[] = ['Projet', V::PROJETS[$d['projet']] ?? $d['projet']];
$rows[] = ['Client', trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? ''))];
$rows[] = ['Email', $d['email'] ?? ''];
$rows[] = ['Téléphone', $d['telephone'] ?? 'non communiqué'];
$rows[] = ['Contact préféré', V::CONTACTS[$d['contactPrefere'] ?? 'email'] ?? ''];
if (!empty($d['bienRef'])) {
    $rows[] = ['Bien concerné', 'Réf. ' . $d['bienRef']];
}
if (!empty($d['typeBien'])) {
    $rows[] = [($d['projet'] === 'acheter' ? 'Bien recherché' : 'Bien'), V::TYPES[$d['typeBien']] ?? $d['typeBien']];
}
if (!empty($d['commune'])) {
    $rows[] = ['Commune', $d['commune'] . (!empty($d['codePostal']) ? ' (' . $d['codePostal'] . ')' : '')];
}
if (!empty($d['adresse'])) {
    $rows[] = ['Adresse', $d['adresse']];
}
if (!empty($d['communes'])) {
    $rows[] = ['Secteur recherché', $d['communes']];
}
if (isset($d['surface'])) {
    $rows[] = ['Surface', $fmt($d['surface'], ' m²')];
}
if (isset($d['pieces'])) {
    $rows[] = ['Pièces', $fmt($d['pieces'])];
}
if (isset($d['chambres'])) {
    $rows[] = ['Chambres', $fmt($d['chambres'])];
}
if (isset($d['terrain'])) {
    $rows[] = ['Terrain', $fmt($d['terrain'], ' m²')];
}
if (!empty($d['etat'])) {
    $rows[] = ['État général', V::ETATS[$d['etat']] ?? $d['etat']];
}
if (isset($d['budget'])) {
    $rows[] = ['Budget maximum', euros($d['budget'])];
}
if (isset($d['surfaceMin'])) {
    $rows[] = ['Surface minimale', $fmt($d['surfaceMin'], ' m²')];
}
if (isset($d['chambresMin'])) {
    $rows[] = ['Chambres minimum', $fmt($d['chambresMin'])];
}
if (!empty($d['echeance'])) {
    $rows[] = ['Temporalité', V::ECHEANCES[$d['echeance']] ?? $d['echeance']];
}
$rows[] = ['Message', $d['message'] ?? '—'];
return $rows;
