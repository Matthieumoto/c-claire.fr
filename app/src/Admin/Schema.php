<?php
declare(strict_types=1);

namespace App\Admin;

/**
 * Description des contenus éditables par Claire. Chaque section indique le fichier
 * (site | temoignages | sector), le chemin dans ce fichier et les champs du formulaire.
 * Types : text, textarea, url, email, tel, checkbox, list (répétable), readonly.
 */
final class Schema
{
    public static function sections(): array
    {
        $step = [['titre', 'Titre', 'text'], ['texte', 'Texte', 'textarea']];
        return [
            'accueil' => [
                'titre' => 'Page d\'accueil', 'file' => 'site', 'path' => 'accueil',
                'intro' => 'Les textes de la page d\'accueil. {prenoms}, {annee}, {q1} et {q3} sont remplacés automatiquement par les vraies valeurs.',
                'fields' => [
                    ['surtitre', 'Surtitre du haut de page', 'text'],
                    ['titre', 'Grand titre', 'text', 'Court : deux ou trois lignes au maximum à l\'écran.'],
                    ['intro', 'Présentation sous le titre', 'textarea'],
                    ['biensTitre', 'Titre de la section des biens', 'text'],
                    ['biensIntro', 'Texte de la section des biens', 'text', '{prenoms} affiche les prénoms des biens en vente.'],
                    ['claireTitre', 'Titre de la section « Claire »', 'text'],
                    ['claireTexte', 'Texte de la section « Claire »', 'textarea'],
                    ['romillyTitre', 'Titre de la section Romilly', 'text'],
                    ['romillyCitation', 'Citation de la section Romilly (sans guillemets)', 'textarea'],
                    ['romillyTexte', 'Texte de la section Romilly', 'textarea'],
                    ['methodeTitre', 'Titre de la méthode', 'text'],
                    ['etapes', 'Étapes de la vente', 'list', $step],
                    ['estimationTitre', 'Titre de l\'encart estimation', 'text'],
                    ['estimationTexte', 'Texte de l\'encart estimation', 'textarea', '{annee}, {q1}, {q3} : chiffres DVF de Romilly-sur-Seine.'],
                    ['secteurTitre', 'Titre de la section secteur', 'text'],
                    ['secteurTexte', 'Texte de la section secteur', 'textarea'],
                    ['finTitre', 'Titre de fin de page', 'text'],
                    ['finTexte', 'Texte de fin de page', 'text'],
                ],
            ],
            'claire' => [
                'titre' => 'Page « Claire »', 'file' => 'site', 'path' => 'claire',
                'fields' => [
                    ['titre', 'Titre', 'text'],
                    ['sousTitre', 'Sous-titre', 'text'],
                    ['intro', 'Introduction', 'textarea'],
                    ['chapitres', 'Chapitres', 'list', [['titre', 'Titre', 'text'], ['citation', 'Citation (facultatif)', 'text'], ['texte', 'Texte', 'textarea']]],
                    ['engagements', 'Engagements', 'list', $step],
                    ['questions', 'Questions à Claire (masqué si vide)', 'list', [['q', 'Question', 'text'], ['r', 'Réponse', 'textarea']]],
                ],
            ],
            'estimation' => [
                'titre' => 'Page « Estimation »', 'file' => 'site', 'path' => 'estimation',
                'fields' => [
                    ['titre', 'Titre', 'text'],
                    ['intro', 'Introduction', 'textarea'],
                    ['etapes', 'Les 4 étapes', 'list', $step],
                    ['criteres', 'Ce que regarde une estimation', 'list', $step],
                    ['faq', 'Questions fréquentes', 'list', [['q', 'Question', 'text'], ['r', 'Réponse', 'textarea']]],
                ],
            ],
            'coordonnees' => [
                'titre' => 'Coordonnées et liens', 'file' => 'site', 'path' => '',
                'fields' => [
                    ['contact.telephone', 'Téléphone', 'tel'],
                    ['contact.email', 'E-mail affiché', 'email'],
                    ['contact.rdvUrl', 'Lien de prise de rendez-vous', 'url'],
                    ['reseaux', 'Réseaux sociaux', 'list', [['nom', 'Nom', 'text'], ['url', 'Adresse', 'url']]],
                    ['liens.avis', 'Lien vers vos avis (Google…)', 'url', 'Facultatif. Affiché sous les témoignages.'],
                    ['liens.honoraires', 'Barème des honoraires (PDF)', 'url'],
                    ['liens.joyaAnnonces', 'Vos annonces sur joya.immo', 'url'],
                    ['liens.joyaProfil', 'Votre profil sur joya.immo', 'url'],
                    ['agence.nom', 'Agence', 'text'],
                    ['agence.adresse', 'Adresse de l\'agence', 'text'],
                    ['agence.codePostal', 'Code postal', 'text'],
                    ['agence.ville', 'Ville', 'text'],
                    ['agence.telephone', 'Téléphone de l\'agence', 'tel'],
                    ['agence.horaires', 'Horaires de l\'agence', 'text'],
                ],
            ],
            'video' => [
                'titre' => 'Vidéos', 'file' => 'site', 'path' => 'video',
                'intro' => 'Lien YouTube (youtube.com ou youtu.be) ou adresse d’un fichier MP4. Les vidéos YouTube ne se chargent que si le visiteur clique (respect de la vie privée). La vidéo promotionnelle s’affiche juste sous le haut de la page d’accueil ; laissez le champ vide pour la masquer.',
                'fields' => [
                    ['presentation', 'Vidéo de présentation (Romilly)', 'url'],
                    ['presentationTitre', 'Titre de la vidéo de présentation', 'text'],
                    ['presentationDuree', 'Durée affichée (ex. « 1 min »)', 'text'],
                    ['transcription', 'Transcription (accessibilité, référencement)', 'textarea'],
                    ['promo', 'Vidéo promotionnelle (motion design)', 'url'],
                    ['promoTitre', 'Titre de la vidéo promotionnelle', 'text'],
                ],
            ],
            'legal' => [
                'titre' => 'Mentions légales', 'file' => 'site', 'path' => 'legal',
                'intro' => 'Tant qu\'un champ est vide, la mention « [À FOURNIR] » apparaît sur le site. Ne renseignez que des informations vérifiées.',
                'fields' => [
                    ['editeur', 'Nom de l\'éditeur', 'text'],
                    ['statutJuridique', 'Statut juridique', 'text', 'Ex. : entreprise individuelle, agent commercial immobilier…'],
                    ['siren', 'SIREN / SIRET', 'text'],
                    ['immatriculation', 'Immatriculation', 'text', 'RCS ou RSAC + ville, ou registre national des entreprises.'],
                    ['adressePro', 'Adresse professionnelle', 'text'],
                    ['tva', 'N° de TVA ou mention d\'exonération', 'text'],
                    ['carteNumero', 'N° de carte professionnelle', 'text'],
                    ['carteActivite', 'Activité de la carte', 'text'],
                    ['carteCci', 'CCI ayant délivré la carte', 'text'],
                    ['garantieFinanciere', 'Garantie financière', 'text', 'Organisme et montant, ou mention de non-détention de fonds.'],
                    ['rcpAssureur', 'Assureur RCP', 'text'],
                    ['rcpContrat', 'N° de contrat RCP', 'text'],
                    ['mediateur', 'Médiateur de la consommation', 'textarea'],
                    ['directeurPublication', 'Directeur de la publication', 'text'],
                    ['hebergeurNom', 'Hébergeur : nom', 'text'],
                    ['hebergeurAdresse', 'Hébergeur : adresse', 'text'],
                    ['hebergeurTelephone', 'Hébergeur : téléphone', 'text'],
                    ['messagerie', 'Service de messagerie (sous-traitant)', 'textarea'],
                ],
            ],
            'temoignages' => [
                'titre' => 'Témoignages', 'file' => 'temoignages', 'path' => '',
                'intro' => 'Uniquement des avis réels, publiés avec l\'accord de leur auteur. Un témoignage n\'apparaît que si la case « Accord de l\'auteur » est cochée. La section est masquée tant qu\'il n\'y en a aucun.',
                'fields' => [
                    ['', 'Témoignages', 'list', [
                        ['texte', 'Texte de l\'avis', 'textarea'],
                        ['auteur', 'Signature affichée (ex. « Sophie M. »)', 'text'],
                        ['commune', 'Commune (facultatif)', 'text'],
                        ['source', 'Source (ex. « Avis Google »)', 'text'],
                        ['date', 'Date (ex. « mars 2026 »)', 'text'],
                        ['autorise', 'Accord de l\'auteur pour la publication', 'checkbox'],
                    ]],
                ],
            ],
            'secteur' => [
                'titre' => 'Communes du secteur', 'file' => 'sector', 'path' => 'communes',
                'intro' => 'Une page « Immobilier à … » n\'est publiée que si la case est cochée. Écrivez-la avec votre connaissance du terrain : une page vide n\'aide personne.',
                'fields' => [
                    ['', 'Communes', 'list', [
                        ['nom', 'Commune', 'readonly'],
                        ['publie', 'Publier la page de cette commune', 'checkbox'],
                        ['intro', 'Introduction (2 ou 3 phrases)', 'textarea'],
                        ['texte', 'Votre regard sur la commune', 'textarea'],
                    ], 'fixed'],
                ],
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::sections()[$key] ?? null;
    }
}
