<?php
declare(strict_types=1);

/*
 * Envoie un e-mail de test avec la configuration réelle du .env (ne révèle aucun secret).
 *   php bin/test-mail.php adresse@exemple.fr
 * À lancer en SSH ou via une tâche planifiée Plesk « Exécuter un script PHP ».
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Config;
use App\Leads\Mailer;

$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    echo "Indique une adresse e-mail : php bin/test-mail.php adresse@exemple.fr" . PHP_EOL;
    exit(1);
}

$transport = (string) Config::get('MAIL_TRANSPORT', 'log');
echo 'Transport : ' . $transport . PHP_EOL;
if ($transport === 'smtp') {
    echo 'Serveur   : ' . Config::get('SMTP_HOST', '(absent)') . ':' . Config::get('SMTP_PORT', '587')
        . ' (' . Config::get('SMTP_SECURE', 'tls') . ')' . PHP_EOL;
    echo 'Identifiant : ' . Config::get('SMTP_USER', '(absent)') . PHP_EOL;
}
echo 'Expéditeur : ' . Config::get('MAIL_FROM', 'site@c-claire.fr') . PHP_EOL;
echo 'Envoi vers : ' . $to . PHP_EOL . PHP_EOL;

try {
    Mailer::send(
        $to,
        'Test d\'envoi du site c-claire.fr',
        "Ceci est un e-mail de test envoyé par le site c-claire.fr le " . date('d/m/Y à H:i') . ".\n\nSi tu le lis, l'envoi d'e-mails fonctionne."
    );
    echo $transport === 'log'
        ? '[INFO]     transport « log » : rien n\'est parti, le message est seulement écrit dans storage/logs.' . PHP_EOL
        : '[OK]       message remis au serveur mail. Vérifie la boîte de réception ET les spams.' . PHP_EOL;
} catch (Throwable $e) {
    echo '[PROBLÈME] échec de l\'envoi : ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
