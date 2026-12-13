<?php
use App\Leads\LeadValidator as V;

$d = $lead['data'];
$objet = (V::PROJETS[$d['projet']] ?? '') . (!empty($d['typeBien']) ? ' — ' . (V::TYPES[$d['typeBien']] ?? '') : '')
    . (!empty($d['commune']) ? ' à ' . $d['commune'] : '') . (!empty($d['bienRef']) ? ' (réf. ' . $d['bienRef'] . ')' : '');
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Votre demande a bien été reçue</title></head>
<body style="margin:0;padding:0;background:#F2EEE6;font-family:Arial,Helvetica,sans-serif;color:#15182A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2EEE6;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#FBF9F5">
<tr><td style="padding:32px 32px 0;font-family:Georgia,'Times New Roman',serif;font-size:20px;letter-spacing:.02em;color:#15182A">Claire KREMER</td></tr>
<tr><td style="padding:8px 32px 0;font-family:Georgia,'Times New Roman',serif;font-size:26px;line-height:1.25">Bonjour <?= e($d['prenom']) ?>,</td></tr>
<tr><td style="padding:14px 32px 0;font-size:16px;line-height:1.6">
Votre demande est bien arrivée. Je la lis personnellement et je reviens vers vous <?= ($d['contactPrefere'] ?? 'email') === 'telephone' ? 'par téléphone' : 'par e-mail' ?>.
</td></tr>
<tr><td style="padding:22px 32px 0">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #D6CDBC;border-bottom:1px solid #D6CDBC">
<tr><td style="padding:12px 0;font-size:13px;color:#585E70;width:40%">Numéro de demande</td><td style="padding:12px 0;font-size:15px"><?= e($lead['id']) ?></td></tr>
<tr><td style="padding:0 0 12px;font-size:13px;color:#585E70">Objet</td><td style="padding:0 0 12px;font-size:15px"><?= e($objet) ?></td></tr>
</table>
</td></tr>
<tr><td style="padding:22px 32px 0;font-size:16px;line-height:1.6">Si votre demande est urgente, vous pouvez m’appeler au <a href="<?= e(tel_href($site['contact']['telephone'])) ?>" style="color:#15182A"><?= e($site['contact']['telephone']) ?></a>.</td></tr>
<tr><td style="padding:22px 32px 32px;font-size:16px;line-height:1.5">À bientôt,<br><strong>Claire KREMER</strong><br><span style="color:#585E70;font-size:14px">Agent immobilier — réseau Joya</span></td></tr>
<tr><td style="padding:18px 32px 28px;border-top:1px solid #D6CDBC;font-size:12px;line-height:1.6;color:#585E70">
Vous recevez cet e-mail parce qu’une demande a été envoyée depuis c-claire.fr avec votre adresse. Si ce n’est pas vous, ignorez simplement ce message.
Vos données sont utilisées uniquement pour répondre à cette demande : <a href="<?= e(App\Config::url()) ?>/confidentialite" style="color:#585E70">politique de confidentialité</a>.
</td></tr>
</table>
</td></tr></table>
</body></html>
