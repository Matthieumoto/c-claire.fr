<?php
declare(strict_types=1);

namespace App\Leads;

use App\Config;
use App\View;

/**
 * Traitement d'une demande : contrôles anti-abus → validation → enregistrement →
 * e-mail à Claire → accusé de réception au visiteur.
 * La demande est enregistrée AVANT l'envoi : une panne SMTP ne fait perdre aucune demande
 * (nouvel essai automatique par bin/purge.php).
 */
final class LeadService
{
    public const DIR = STORAGE . '/leads';
    public const CONSENTS = STORAGE . '/consents';

    /** @return array{ok:bool, status:int, id?:string, errors?:array, message?:string, data?:array} */
    public function submit(array $input): array
    {
        if (!\App\Http::sameOrigin()) {
            return ['ok' => false, 'status' => 403, 'message' => 'Requête refusée.'];
        }
        // Pot de miel : un humain ne voit pas ce champ. On répond « succès » sans rien faire.
        if (trim((string) ($input['site_web'] ?? '')) !== '') {
            log_line('leads', 'pot de miel déclenché');
            return ['ok' => true, 'status' => 200, 'id' => 'CC-' . date('ymd') . '-0000'];
        }
        $guard = FormGuard::check($input['_jeton'] ?? null);
        if ($guard !== true) {
            log_line('leads', 'jeton refusé : ' . $guard);
            $msg = $guard === 'expire'
                ? 'La page est restée ouverte trop longtemps. Rechargez-la puis renvoyez votre demande.'
                : 'Votre demande n\'a pas pu être vérifiée. Réessayez dans quelques secondes.';
            return ['ok' => false, 'status' => 400, 'message' => $msg];
        }
        $v = new LeadValidator();
        if (!$v->validate($input)) {
            return ['ok' => false, 'status' => 422, 'errors' => $v->errors(), 'message' => 'Quelques informations sont à corriger.'];
        }
        // Plafond d'enregistrement : par adresse IP (/64 en IPv6) et global. Au-delà, la demande est refusée.
        if (!RateLimiter::hit('lead', [[5, 3600], [12, 86400]]) || !RateLimiter::hitGlobal('lead', 2000, 86400)) {
            return ['ok' => false, 'status' => 429, 'message' => 'Trop de demandes envoyées depuis cette connexion. Réessayez plus tard ou appelez directement Claire.'];
        }

        $data = $v->data();
        // Plafonds d'envoi : au-delà, la demande est enregistrée (visible dans l'espace admin) mais sans e-mail.
        $ackAllowed = RateLimiter::hitValue('lead-email', self::emailKey((string) ($data['email'] ?? '')), [[2, 3600], [3, 86400]]);
        $mailAllowed = RateLimiter::hitGlobal('lead-mail', 200, 86400);
        if (!$ackAllowed || !$mailAllowed) {
            log_line('leads', 'plafond d\'envoi atteint : ' . ($mailAllowed ? 'accusé non envoyé' : 'aucun e-mail envoyé'));
        }
        $lead = [
            'id' => self::newId(),
            'createdAt' => date('c'),
            'data' => $data,
            'mail' => ['claire' => 'pending', 'ack' => Config::bool('MAIL_ACK', true) && $ackAllowed && $mailAllowed ? 'pending' : 'off', 'attempts' => 0, 'error' => null],
            'traitee' => false,
        ];
        try {
            json_write(self::DIR . '/' . $lead['id'] . '.json', $lead);
        } catch (\Throwable $e) {
            log_line('leads', 'enregistrement impossible : ' . $e->getMessage());
        }
        if (($data['consentEmail'] ?? false) || ($data['consentTel'] ?? false)) {
            $this->recordConsent($lead);
        }
        $sent = $mailAllowed ? $this->deliver($lead) : true;
        if (!$sent && !is_file(self::DIR . '/' . $lead['id'] . '.json')) {
            return ['ok' => false, 'status' => 500, 'message' => 'Votre demande n\'a pas pu être transmise.'];
        }
        return ['ok' => true, 'status' => 200, 'id' => $lead['id'], 'data' => $data];
    }

    /** Adresse normalisée pour le quota : minuscules, sans +tag, sans points pour Gmail. */
    public static function emailKey(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', mb_strtolower(trim($email)), 2), 2, '');
        $local = explode('+', $local, 2)[0];
        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }
        if ($domain === 'gmail.com') {
            $local = str_replace('.', '', $local);
        }
        return $local . '@' . $domain;
    }

    /** Envoie (ou renvoie) les e-mails d'une demande et met à jour son statut. */
    public function deliver(array $lead): bool
    {
        $site = \App\Content::site();
        $d = $lead['data'];
        $ok = true;
        $lead['mail']['attempts'] = ($lead['mail']['attempts'] ?? 0) + 1;
        if (($lead['mail']['claire'] ?? '') !== 'sent') {
            try {
                $vars = ['lead' => $lead, 'site' => $site];
                Mailer::send(
                    (string) Config::get('MAIL_TO', $site['contact']['email']),
                    self::subject($lead),
                    View::partial('emails/lead-claire-text', $vars),
                    View::partial('emails/lead-claire-html', $vars),
                    [$d['email'], trim($d['prenom'] . ' ' . $d['nom'])]
                );
                $lead['mail']['claire'] = 'sent';
            } catch (\Throwable $e) {
                $ok = false;
                $lead['mail']['claire'] = 'error';
                $lead['mail']['error'] = mb_substr($e->getMessage(), 0, 300);
                log_line('mail', 'échec envoi à Claire ' . $lead['id'] . ' : ' . $e->getMessage());
            }
        }
        if (($lead['mail']['ack'] ?? '') === 'pending' || ($lead['mail']['ack'] ?? '') === 'error') {
            try {
                $vars = ['lead' => $lead, 'site' => $site];
                Mailer::send(
                    $d['email'],
                    'Votre demande a bien été reçue — Claire KREMER',
                    View::partial('emails/lead-ack-text', $vars),
                    View::partial('emails/lead-ack-html', $vars),
                    [$site['contact']['email'], $site['identite']['nom']]
                );
                $lead['mail']['ack'] = 'sent';
            } catch (\Throwable $e) {
                $lead['mail']['ack'] = 'error';
                log_line('mail', 'échec accusé de réception ' . $lead['id'] . ' : ' . $e->getMessage());
            }
        }
        $file = self::DIR . '/' . $lead['id'] . '.json';
        if (is_file($file)) {
            json_write($file, $lead);
        }
        return $ok;
    }

    public static function subject(array $lead): string
    {
        $d = $lead['data'];
        $parts = ['Nouvelle demande', LeadValidator::PROJETS[$d['projet']] ?? 'Demande'];
        if (!empty($d['typeBien'])) {
            $where = $d['commune'] ?? $d['communes'] ?? '';
            $parts[] = (LeadValidator::TYPES[$d['typeBien']] ?? '') . ($where ? ' — ' . $where : '');
        }
        if (!empty($d['bienRef'])) {
            $parts[] = 'réf. ' . $d['bienRef'];
        }
        return implode(' · ', array_filter($parts)) . ' (' . $lead['id'] . ')';
    }

    private static function newId(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $s = '';
        for ($i = 0; $i < 4; $i++) {
            $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'CC-' . date('ymd') . '-' . $s;
    }

    /** Preuve de consentement (loi n° 2025-594 : conservation 3 ans, validité 1 an pour le téléphone). */
    private function recordConsent(array $lead): void
    {
        $d = $lead['data'];
        $line = [
            'demande' => $lead['id'],
            'date' => $lead['createdAt'],
            'email' => $d['email'],
            'telephone' => ($d['consentTel'] ?? false) ? ($d['telephone'] ?? null) : null,
            'canaux' => array_values(array_filter([($d['consentEmail'] ?? false) ? 'email' : null, ($d['consentTel'] ?? false) ? 'telephone' : null])),
            'textes' => array_filter([
                'email' => ($d['consentEmail'] ?? false) ? LeadValidator::CONSENT_EMAIL : null,
                'telephone' => ($d['consentTel'] ?? false) ? LeadValidator::CONSENT_TEL : null,
            ]),
            'version' => LeadValidator::CONSENT_VERSION,
            'telephoneValableJusquau' => ($d['consentTel'] ?? false) ? date('Y-m-d', strtotime('+1 year')) : null,
            'page' => $d['origine'] ?? null,
        ];
        if (!is_dir(self::CONSENTS)) {
            mkdir(self::CONSENTS, 0775, true);
        }
        file_put_contents(self::CONSENTS . '/' . date('Y') . '.jsonl', json_encode($line, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    }

    /** @return array<int,array> demandes, plus récentes d'abord */
    public static function all(): array
    {
        $out = [];
        foreach (glob(self::DIR . '/CC-*.json') ?: [] as $f) {
            $l = json_read($f, null);
            if ($l) {
                $out[] = $l;
            }
        }
        usort($out, fn ($a, $b) => strcmp($b['createdAt'], $a['createdAt']));
        return $out;
    }

    public static function find(string $id): ?array
    {
        if (!preg_match('/^CC-\d{6}-[A-Z0-9]{4}$/', $id)) {
            return null;
        }
        return json_read(self::DIR . '/' . $id . '.json', null);
    }

    public static function save(array $lead): void
    {
        json_write(self::DIR . '/' . $lead['id'] . '.json', $lead);
    }

    public static function delete(string $id): void
    {
        if (preg_match('/^CC-\d{6}-[A-Z0-9]{4}$/', $id)) {
            @unlink(self::DIR . '/' . $id . '.json');
        }
    }
}
