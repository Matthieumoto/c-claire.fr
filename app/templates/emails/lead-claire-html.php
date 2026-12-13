<?php
$rows = include __DIR__ . '/_fields.php';
$d = $lead['data'];
$ts = strtotime($lead['createdAt']);
$telLink = !empty($d['telephone']) ? tel_href($d['telephone']) : null;
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?= e(App\Leads\LeadService::subject($lead)) ?></title></head>
<body style="margin:0;padding:0;background:#F2EEE6;font-family:Arial,Helvetica,sans-serif;color:#15182A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2EEE6;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FBF9F5">
<tr><td style="padding:28px 32px 8px;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#9E4428">Nouvelle demande C-Claire</td></tr>
<tr><td style="padding:0 32px 6px;font-family:Georgia,'Times New Roman',serif;font-size:26px;line-height:1.25"><?= e(App\Leads\LeadValidator::PROJETS[$d['projet']] ?? '') ?> — <?= e(trim($d['prenom'] . ' ' . $d['nom'])) ?></td></tr>
<tr><td style="padding:0 32px 22px;font-size:13px;color:#585E70">Demande n° <?= e($lead['id']) ?> · <?= e(date('d/m/Y', $ts)) ?> à <?= e(date('H:i', $ts)) ?></td></tr>
<tr><td style="padding:0 32px 20px">
  <a href="mailto:<?= e($d['email']) ?>" style="display:inline-block;background:#15182A;color:#F2EEE6;text-decoration:none;padding:12px 18px;font-size:14px;margin:0 8px 8px 0">Répondre par e-mail</a>
  <?php if ($telLink): ?><a href="<?= e($telLink) ?>" style="display:inline-block;border:1px solid #15182A;color:#15182A;text-decoration:none;padding:11px 18px;font-size:14px;margin:0 0 8px">Appeler <?= e($d['telephone']) ?></a><?php endif; ?>
</td></tr>
<tr><td style="padding:0 32px 28px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #D6CDBC">
<?php foreach ($rows as [$label, $value]): ?>
<tr>
  <td valign="top" style="padding:10px 12px 10px 0;border-bottom:1px solid #D6CDBC;font-size:13px;color:#585E70;width:38%"><?= e($label) ?></td>
  <td valign="top" style="padding:10px 0;border-bottom:1px solid #D6CDBC;font-size:15px;line-height:1.5"><?= nl2br(e($value)) ?></td>
</tr>
<?php endforeach; ?>
</table>
</td></tr>
<tr><td style="padding:0 32px 28px;font-size:13px;line-height:1.6;color:#585E70">
Prospection par e-mail : <strong><?= ($d['consentEmail'] ?? false) ? 'accord donné' : 'non' ?></strong><br>
Prospection par téléphone : <strong><?= ($d['consentTel'] ?? false) ? 'accord donné (valable 1 an)' : 'non — rappel uniquement pour cette demande' ?></strong>
<?php if (!empty($d['origine'])): ?><br>Envoyée depuis : <?= e(App\Config::url() . $d['origine']) ?><?php endif; ?>
</td></tr>
</table>
</td></tr></table>
</body></html>
