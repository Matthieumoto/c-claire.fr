# Blog c-claire.fr (état au 2026-12-15)

## État
- En ligne : 10 articles (datés du 13/12), photo différente par article, schéma SVG, signature Claire KREMER.
- Branche feat/blog, non fusionnée, non poussée.
- Tâche planifiée cclaire-article (mardi, vendredi) : brouillons seulement. Son texte interdit d'écrire dans public/.

## Mise en ligne
- Texte : MCP PulseHeberg, cible web, /c-claire.fr. Photos : copie FTP à la main. Dessins SVG : envoyables par le MCP.

## Prochaines étapes
- Google Search Console (sitemap).
- Relire les points sensibles : frais de notaire 6,32 %, aides 2027.
- Article « sport » avec lien GymLeague : accord de Claire requis.
- La tâche cclaire-article dessine aussi le <slug>-illu.svg de chaque brouillon.

## Mise à jour 2026-12-15 (non déployée)
- Charte Joya (Barlow, Inter, bleu nuit, or), logo Joya, e-mail et téléphones en image (bin/contact-images.sh), liens « fiche sur joya.immo ».
- Blog : photos CC0 par sujet (docs/photos-blog.md), dessins SVG retirés, dates étalées (5 en ligne jusqu'au 12-15, 7 programmées 12-18 à 01-15).
- Tâche cclaire-article : photo libre via Openverse, date future permise, 3 sources visées.
- À faire : déployer (feat/blog, rien envoyé en ligne), enrichir les 12 articles (chiffres officiels vérifiés).

## Reprise : déploiement en attente (2026-12-15)
- Tout est commité et poussé sur GitHub (Matthieumoto/c-claire.fr, branches `main` et `feat/blog`, remote HTTPS). Rien n'est en ligne sur c-claire.fr.
- Blocage : le MCP Pulse ne sait pas envoyer de binaires. Correction en cours côté MCP ; l'utilisateur prévient quand c'est prêt, puis nouvelle conversation.
- À envoyer (dossier local `deploy-binaires/assets/`, ignoré par git, recréable depuis `public/assets/fonts` et `public/assets/img`) vers `/c-claire.fr/public/assets/` : polices woff2, logos Joya, images de contact, photos webp du blog.
- Puis fichiers texte : `app/`, `content/blog/*.json`, `public/assets/css/site.css`, `public/assets/js/{app,wizard}.js`, `public/500.html`, SVG de schémas du blog.
- Ensuite : vérifier chaque page par curl (200, aucun e-mail ni numéro en clair). Les 7 articles datés après le 15 décembre seront cachés jusqu'à leur date.

## 2026-12-15 soir : envoi d'images et article de test
- Images libres : Unsplash + `pulse_fetch_url` (sha256 identiques). Jamais `pulse_upload` avec un chemin local. Tâches cclaire-article et gymleague-article modifiées ; charte : licence Unsplash au lieu de CC0.
- Article de test en ligne : /blog/acheter-en-copropriete (avec photo, sur le code du 13/12).
- Déploiement du code : PAS commencé. Attend 31 binaires à déposer dans `/home/mmi25a08/transfert` (dossier local `deploy-binaires/a-deposer/`, empreintes `deploy-binaires/a-deposer.sha256`).
- Ensuite, binaires d'abord (pulse_upload depuis transfert), puis : app/src/helpers.php, Seo.php ; Blog.php + templates article/blog ; Pages.php, public/index.php ; autres templates, CSS, JS ; SVG schémas, 500.html, .htaccess racine ; content/blog/*.json en dernier.
- Vérifier après chaque lot : /, /contact, /blog, un article. /blog/estimer-sa-maison répondra 404 jusqu'au 18 (voulu).

## 2026-12-15 : DÉPLOYÉ (remplace les points « à déployer » ci-dessus)
- En ligne : 31 binaires et 46 fichiers texte, sha256 identiques au local. 14 pages en 200, 165 ressources en 200, aucun e-mail ni numéro en clair.
- Méthode : `scp` vers `/home/mmi25a08/transfert` (mot de passe tapé par l'utilisateur), puis `pulse_upload` (sauvegarde automatique, retour arrière : `pulse_restore`).
- Restent sur le serveur, inutiles : les 11 `public/assets/img/blog/*-illu.svg` ; dans `transfert` : les 31 binaires et le dossier `texte/`.
- Non fait : `git push` de `feat/blog`.

## 2026-12-18 : dates recalées, publication le jour même
- 14 articles redatés en mardi/vendredi passés, du 2026-11-03 au 2026-12-18 (un par créneau, ordre des liens internes respecté). Dates aussi corrigées sur le serveur (sha256 identiques, 14 pages en 200).
- Tâche cclaire-article (mardi, vendredi 9 h) : date = jour d'exécution, publication immédiate, curl 200 obligatoire. Plus de date future (charte.md mise à jour).
- Réserve : plusieurs textes disent « en décembre 2026 » alors que leur date affichée est en novembre.
