<?php
declare(strict_types=1);

namespace App\Leads;

/**
 * Validation serveur stricte (listes blanches, bornes, longueurs) et assainissement.
 * Les règles sont les mêmes que celles affichées côté navigateur.
 */
final class LeadValidator
{
    public const PROJETS = ['vendre' => 'Vendre', 'estimer' => 'Faire estimer', 'acheter' => 'Acheter', 'autre' => 'Autre demande', 'visite' => 'Demande de visite', 'question' => 'Question sur un bien'];
    public const TYPES = ['maison' => 'Maison', 'appartement' => 'Appartement', 'terrain' => 'Terrain', 'immeuble' => 'Immeuble', 'local' => 'Local professionnel', 'autre' => 'Autre'];
    public const ETATS = ['a-renover' => 'À rénover', 'a-rafraichir' => 'À rafraîchir', 'bon-etat' => 'Bon état', 'tres-bon-etat' => 'Très bon état ou rénové', 'neuf' => 'Neuf ou récent'];
    public const ECHEANCES = ['immediat' => 'Immédiatement', 'moins-3-mois' => 'Dans moins de 3 mois', '3-6-mois' => 'Dans 3 à 6 mois', 'reflexion' => 'Je réfléchis encore'];
    public const CONTACTS = ['email' => 'Par e-mail', 'telephone' => 'Par téléphone'];

    /** Textes exacts des consentements (conservés avec la preuve). */
    public const CONSENT_EMAIL = "J'accepte de recevoir de Claire KREMER, par e-mail, des propositions de biens ou d'informations liées à mon projet immobilier. Je peux me désinscrire à tout moment.";
    public const CONSENT_TEL = "J'accepte d'être appelé(e) par Claire KREMER pour des propositions commerciales au-delà de cette demande (accord valable 1 an, révocable à tout moment).";
    public const CONSENT_VERSION = '2026-10-v1';

    private array $errors = [];
    private array $data = [];

    public function validate(array $in): bool
    {
        $this->errors = [];
        $d = [];
        $d['projet'] = $this->enum($in, 'projet', self::PROJETS, 'Choisissez votre projet.', true);
        $p = $d['projet'];
        $isSeller = in_array($p, ['vendre', 'estimer'], true);
        $isBuyer = $p === 'acheter';
        $isProperty = in_array($p, ['visite', 'question'], true);

        $d['typeBien'] = $this->enum($in, 'typeBien', self::TYPES, 'Choisissez le type de bien.', $isSeller || $isBuyer);
        if ($isSeller) {
            $d['commune'] = $this->text($in, 'commune', 80, 'Indiquez la commune du bien.', true);
            $d['codePostal'] = $this->postal($in);
            $d['adresse'] = $this->text($in, 'adresse', 160);
            $d['surface'] = $this->number($in, 'surface', 5, 10000, 'Surface : indiquez un nombre entre 5 et 10 000 m².');
            $d['pieces'] = $this->number($in, 'pieces', 1, 50, 'Pièces : indiquez un nombre entre 1 et 50.');
            $d['chambres'] = $this->number($in, 'chambres', 0, 30, 'Chambres : indiquez un nombre entre 0 et 30.');
            $d['terrain'] = $this->number($in, 'terrain', 0, 1000000, 'Terrain : indiquez une surface en m² (jusqu\'à 1 000 000).');
            $d['etat'] = $this->enum($in, 'etat', self::ETATS, 'Choisissez l\'état général.');
        }
        if ($isBuyer) {
            $d['communes'] = $this->text($in, 'communes', 200, 'Indiquez au moins une commune ou un secteur.', true);
            $d['budget'] = $this->number($in, 'budget', 10000, 10000000, 'Budget : indiquez un montant entre 10 000 et 10 000 000 €.');
            $d['surfaceMin'] = $this->number($in, 'surfaceMin', 5, 10000, 'Surface minimale : indiquez un nombre entre 5 et 10 000 m².');
            $d['chambresMin'] = $this->number($in, 'chambresMin', 0, 30, 'Chambres : indiquez un nombre entre 0 et 30.');
        }
        if (!in_array($p, ['autre', 'visite', 'question'], true)) {
            $d['echeance'] = $this->enum($in, 'echeance', self::ECHEANCES, 'Choisissez une échéance.', $p !== null);
        }
        $d['prenom'] = $this->text($in, 'prenom', 60, 'Indiquez votre prénom.', true);
        $d['nom'] = $this->text($in, 'nom', 60, 'Indiquez votre nom.', true);
        $d['email'] = $this->email($in);
        $d['contactPrefere'] = $this->enum($in, 'contactPrefere', self::CONTACTS, 'Choisissez un moyen de contact.') ?? 'email';
        $d['telephone'] = $this->phone($in, $d['contactPrefere'] === 'telephone');
        $needsMessage = in_array($p, ['autre', 'question'], true);
        $d['message'] = $this->text($in, 'message', 3000, $p === 'question' ? 'Écrivez votre question.' : 'Dites en quelques mots ce que vous souhaitez.', $needsMessage, true);
        $d['consentEmail'] = $this->bool($in, 'consentEmail');
        $d['consentTel'] = $this->bool($in, 'consentTel');
        if ($d['consentTel'] && !$d['telephone']) {
            $this->errors['telephone'] ??= 'Indiquez un numéro pour accepter les appels.';
        }
        $ref = strtoupper(trim((string) ($in['bienRef'] ?? '')));
        $d['bienRef'] = preg_match('/^[A-Z]{1,4}\d{1,7}$/', $ref) ? $ref : null;
        if ($isProperty && !$d['bienRef']) {
            $this->errors['projet'] = 'Le bien concerné est introuvable. Rechargez la page.';
        }
        $origin = (string) ($in['origine'] ?? '');
        $d['origine'] = preg_match('#^/[a-z0-9/\-]{0,120}$#', $origin) ? $origin : null;

        $this->data = array_filter($d, fn ($v) => $v !== null && $v !== '');
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function data(): array
    {
        return $this->data;
    }

    // ── règles ───────────────────────────────────────────────────────────────

    private function clean(mixed $v, bool $multiline = false): string
    {
        $v = is_scalar($v) ? (string) $v : '';
        $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
        // caractères de contrôle (et retours ligne hors champs multilignes) supprimés
        $v = $multiline ? preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r", '', $v)) : preg_replace('/\p{C}/u', ' ', $v);
        $v = $multiline ? preg_replace("/\n{3,}/", "\n\n", (string) $v) : preg_replace('/\s+/u', ' ', (string) $v);
        return trim((string) $v);
    }

    private function text(array $in, string $k, int $max, ?string $msg = null, bool $required = false, bool $multiline = false): ?string
    {
        $v = $this->clean($in[$k] ?? '', $multiline);
        if ($v === '') {
            if ($required) {
                $this->errors[$k] = $msg ?? 'Ce champ est requis.';
            }
            return null;
        }
        if (mb_strlen($v) > $max) {
            $this->errors[$k] = 'Texte trop long (' . nombre($max) . ' caractères maximum).';
            return null;
        }
        return $v;
    }

    private function enum(array $in, string $k, array $allowed, string $msg, bool $required = false): ?string
    {
        $v = (string) ($in[$k] ?? '');
        if ($v === '') {
            if ($required) {
                $this->errors[$k] = $msg;
            }
            return null;
        }
        if (!array_key_exists($v, $allowed)) {
            $this->errors[$k] = $msg;
            return null;
        }
        return $v;
    }

    private function number(array $in, string $k, int $min, int $max, string $msg): ?int
    {
        $raw = str_replace([' ', "\u{202F}", "\u{00A0}", '€', 'm²', 'm2'], '', (string) ($in[$k] ?? ''));
        if ($raw === '') {
            return null;
        }
        $raw = str_replace(',', '.', $raw);
        if (!is_numeric($raw) || (float) $raw < $min || (float) $raw > $max) {
            $this->errors[$k] = $msg;
            return null;
        }
        return (int) round((float) $raw);
    }

    private function postal(array $in): ?string
    {
        $v = preg_replace('/\s/', '', (string) ($in['codePostal'] ?? ''));
        if ($v === '') {
            return null;
        }
        if (!preg_match('/^(0[1-9]|[1-8]\d|9[0-8]|2[AB])\d{3}$/', $v)) {
            $this->errors['codePostal'] = 'Le code postal doit comporter 5 chiffres.';
            return null;
        }
        return $v;
    }

    private function email(array $in): ?string
    {
        $v = $this->clean($in['email'] ?? '');
        if ($v === '') {
            $this->errors['email'] = 'Indiquez votre adresse e-mail.';
            return null;
        }
        if (mb_strlen($v) > 160 || !filter_var($v, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;]/', $v)) {
            $this->errors['email'] = 'Cette adresse e-mail ne semble pas valide (exemple : prenom.nom@exemple.fr).';
            return null;
        }
        return mb_strtolower($v);
    }

    private function phone(array $in, bool $required): ?string
    {
        $v = preg_replace('/[\s.\-()]/', '', (string) ($in['telephone'] ?? ''));
        if ($v === '') {
            if ($required) {
                $this->errors['telephone'] = 'Indiquez un numéro pour que Claire puisse vous rappeler.';
            }
            return null;
        }
        if (preg_match('/^(?:\+33|0033)([1-9]\d{8})$/', $v, $m)) {
            $v = '0' . $m[1];
        }
        if (preg_match('/^0[1-9]\d{8}$/', $v)) {
            return trim(chunk_split($v, 2, ' '));
        }
        if (preg_match('/^\+\d{8,15}$/', $v)) {
            return $v;
        }
        $this->errors['telephone'] = 'Ce numéro ne semble pas valide (exemple : 06 12 34 56 78).';
        return null;
    }

    private function bool(array $in, string $k): bool
    {
        $v = $in[$k] ?? false;
        return $v === true || in_array($v, ['1', 'on', 'true', 'oui'], true);
    }
}
