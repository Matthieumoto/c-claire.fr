# Site de Claire KREMER, agent immobilier

Code source de [c-claire.fr](https://c-claire.fr), le site d'une agente immobilière du réseau Joya à Romilly-sur-Seine (Aube).

![Page d'accueil de c-claire.fr](docs/img/accueil.jpg)

## Ce que fait le site

- Accueil avec les biens à vendre, la méthode de vente et les prix du marché local
- Liste et fiche détaillée des biens, synchronisées automatiquement depuis le logiciel de l'agence
- Demande d'estimation et formulaire de contact (questionnaire guidé, envoi par mail)
- Pages secteur et communes, avec les prix au m² calculés à partir des ventes réelles (données DVF)
- Blog
- Back-office : modification des textes du site, suivi des demandes, synchronisation des biens
- SEO : sitemap, robots.txt, données structurées

## Technique

- PHP 8.3 sans framework : petit routeur, gabarits PHP, contenu en JSON
- Envoi des mails avec PHPMailer (inclus dans `vendor/`, pas de Composer)
- Tâches planifiées (`bin/`) : synchronisation des biens toutes les heures, mise à jour mensuelle des chiffres du marché
- HTML, CSS et JavaScript côté navigateur

## Organisation

```
app/        code PHP (routeur, pages, back-office, gabarits)
bin/        scripts en ligne de commande et tâches planifiées
content/    textes du site en JSON
public/     racine web (index.php, CSS, JS, images)
docs/       notes de travail
```

## Lancer le projet en local

```bash
cp .env.example .env   # puis remplir les valeurs utiles
php bin/admin-password.php   # empreinte du mot de passe du back-office, à coller dans .env
php -S localhost:8080 -t public public/router.php
```

Les identifiants (SMTP, mot de passe du back-office) vont uniquement dans `.env`, qui n'est jamais versionné.

## Auteur

Matthieu Kremer ([@Matthieumoto](https://github.com/Matthieumoto))
