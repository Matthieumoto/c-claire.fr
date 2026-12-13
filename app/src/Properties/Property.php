<?php
declare(strict_types=1);

namespace App\Properties;

/**
 * Bien immobilier normalisé, indépendant de la source (Netty, flux officiel…).
 *
 * Schéma (clés du tableau $d) :
 *   id, source, externalId, reference, name, title, typeLabel, description (HTML nettoyé),
 *   transaction, type, price, priceExcludingFees, fees, feesPayer (vendeur|acquereur), feesPercent,
 *   notaryFees, city, postalCode, surface, surfaceCarrez, landSurface, rooms, bedrooms,
 *   images[] {src, large, small, variants?}, energy {dpe, ges, costMin, costMax, costYears,
 *   excessive, dpeImage, gesImage}, legal (texte réglementaire de la source), features[][label,value],
 *   roomsDetail[], highlights[], annexes[], badges[], virtualTour, video, sourceUrl, slug,
 *   createdAt, updatedAt, publishedAt, active, deactivatedAt, syncedAt, hash
 */
final class Property
{
    public function __construct(public readonly array $d)
    {
    }

    public function __get(string $key): mixed
    {
        return $this->d[$key] ?? null;
    }

    public function ref(): string
    {
        return (string) $this->d['reference'];
    }

    public function name(): ?string
    {
        return $this->d['name'] ?? null;
    }

    /** Le prénom donné par Claire (« Louna ») ou, à défaut, le type de bien. */
    public function displayName(): string
    {
        return $this->name() ?? ($this->d['typeLabel'] ?? 'Bien');
    }

    public function url(): string
    {
        return '/biens/' . $this->d['slug'];
    }

    public function isActive(): bool
    {
        return (bool) ($this->d['active'] ?? false);
    }

    public function typeLabel(): string
    {
        return (string) ($this->d['typeLabel'] ?? ucfirst((string) $this->d['type']));
    }

    /** Ligne de faits courte : « Maison mitoyenne · 3 pièces · 2 ch. · 80 m² ». */
    public function factsLine(bool $withLand = true, bool $withType = true): string
    {
        $parts = $withType ? [$this->typeLabel()] : [];
        if ($this->d['rooms'] ?? null) {
            $parts[] = $this->d['rooms'] . ' ' . pluriel((int) $this->d['rooms'], 'pièce');
        }
        if ($this->d['bedrooms'] ?? null) {
            $parts[] = $this->d['bedrooms'] . ' ch.';
        }
        if ($this->d['surface'] ?? null) {
            $parts[] = m2($this->d['surface']);
        }
        if ($withLand && ($this->d['landSurface'] ?? null)) {
            $parts[] = 'terrain ' . m2($this->d['landSurface']);
        }
        return implode(' · ', $parts);
    }

    public function priceLabel(): string
    {
        return $this->d['price'] ? euros($this->d['price']) : 'Prix sur demande';
    }

    /** Mention d'honoraires obligatoire (arrêté du 10 janvier 2017). */
    public function feesLabel(bool $short = false): string
    {
        $payer = $this->d['feesPayer'] ?? null;
        if ($payer === 'acquereur' && ($this->d['feesPercent'] ?? null)) {
            $pct = nombre($this->d['feesPercent'], 2) . "\u{00A0}%";
            if ($short) {
                return 'Honoraires inclus : ' . $pct . ' TTC (acquéreur)';
            }
            return 'Honoraires inclus : ' . $pct . ' TTC du prix hors honoraires, à la charge de l\'acquéreur. Prix hors honoraires : ' . euros($this->d['priceExcludingFees']) . '.';
        }
        if ($payer === 'vendeur') {
            return 'Honoraires à la charge du vendeur';
        }
        return '';
    }

    public function city(): string
    {
        return (string) $this->d['city'];
    }

    /** @return array<int,array> */
    public function images(): array
    {
        return $this->d['images'] ?? [];
    }

    public function mainImage(): ?array
    {
        return $this->d['images'][0] ?? null;
    }

    public function dpe(): ?string
    {
        return $this->d['energy']['dpe'] ?? null;
    }

    public function badges(): array
    {
        return $this->d['badges'] ?? [];
    }

    public function altFor(int $i): string
    {
        $base = $this->typeLabel() . ' à ' . $this->city() . ($this->d['surface'] ? ', ' . m2($this->d['surface']) : '');
        return $i === 0 ? $base : $base . ' — photo ' . ($i + 1);
    }
}
