<?php
declare(strict_types=1);

namespace App\Properties\Sources;

interface PropertySource
{
    /** Identifiant court (journalisation, admin). */
    public function name(): string;

    /**
     * Retourne la liste complète des biens actifs, au format normalisé (cf. Property).
     * Doit lever une exception si la liste est incomplète : la synchronisation ne doit
     * jamais désactiver des biens à partir d'une réponse partielle.
     *
     * @param array<string,array> $previous biens normalisés déjà en cache, indexés par référence
     * @return array<int,array>
     */
    public function fetchAll(array $previous, ?callable $log = null): array;
}
