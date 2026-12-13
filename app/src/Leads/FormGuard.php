<?php
declare(strict_types=1);

namespace App\Leads;

use App\Config;

/**
 * Jeton de formulaire signé (HMAC) — sans cookie ni session.
 * Il prouve que le formulaire a été servi par le site et sert de piège temporel :
 * un envoi moins de 3 secondes après l'obtention du jeton est refusé (robot).
 */
final class FormGuard
{
    private const MIN_SECONDS = 3;
    private const MAX_SECONDS = 172800; // 48 h

    public static function token(string $purpose = 'lead'): string
    {
        $ts = (string) time();
        return rtrim(strtr(base64_encode($ts), '+/', '-_'), '=') . '.' . self::sign($purpose, $ts);
    }

    public static function check(?string $token, string $purpose = 'lead'): string|true
    {
        if (!$token || !str_contains($token, '.')) {
            return 'jeton';
        }
        [$b64, $sig] = explode('.', $token, 2);
        $ts = base64_decode(strtr($b64, '-_', '+/'), true);
        if ($ts === false || !ctype_digit($ts) || !hash_equals(self::sign($purpose, $ts), $sig)) {
            return 'jeton';
        }
        $age = time() - (int) $ts;
        if ($age < self::MIN_SECONDS) {
            return 'trop-rapide';
        }
        if ($age > self::MAX_SECONDS) {
            return 'expire';
        }
        return true;
    }

    private static function sign(string $purpose, string $ts): string
    {
        return substr(hash_hmac('sha256', $purpose . '|' . $ts, Config::secret()), 0, 32);
    }
}
