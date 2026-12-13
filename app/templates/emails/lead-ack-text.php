<?php
use App\Leads\LeadValidator as V;

$d = $lead['data'];
echo 'Bonjour ' . $d['prenom'] . ",\n\n";
echo "Votre demande est bien arrivée. Je la lis personnellement et je reviens vers vous "
    . (($d['contactPrefere'] ?? 'email') === 'telephone' ? "par téléphone" : "par e-mail") . ".\n\n";
echo 'Numéro de demande : ' . $lead['id'] . "\n";
echo 'Objet : ' . (V::PROJETS[$d['projet']] ?? '') . (!empty($d['typeBien']) ? ' — ' . (V::TYPES[$d['typeBien']] ?? '') : '')
    . (!empty($d['commune']) ? ' à ' . $d['commune'] : '') . (!empty($d['bienRef']) ? ' (réf. ' . $d['bienRef'] . ')' : '') . "\n\n";
echo 'Si votre demande est urgente, vous pouvez m\'appeler au ' . $site['contact']['telephone'] . ".\n\n";
echo "À bientôt,\nClaire KREMER\nAgent immobilier — réseau Joya\n" . $site['contact']['telephone'] . "\n" . App\Config::url() . "\n\n";
echo "—\nVous recevez cet e-mail parce qu'une demande a été envoyée depuis c-claire.fr avec votre adresse. "
    . "Si ce n'est pas vous, ignorez simplement ce message. Vos données sont utilisées uniquement pour répondre à cette demande : "
    . App\Config::url() . "/confidentialite\n";
