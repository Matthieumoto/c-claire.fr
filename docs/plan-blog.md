# Plan du blog c-claire.fr

Rédigé le 2026-12-13. Rien n'est encore en ligne.

## Règles décidées
- Zone : l'Aube.
- Rythme : 2 articles par semaine (mardi et vendredi, proposition).
- Questions : exports AlsoAsked, comme pour GymLeague.
- Un article sport avec un lien de c-claire.fr vers gymleague.fr.

## Publication (proposition)
1. La tâche planifiée prépare un **brouillon**.
2. Claire le relit (prix, règles, ton).
3. Mise en ligne après son accord.

## Exports AlsoAsked à faire (France, français)
- « acheter une maison »
- « vendre sa maison »
- « estimation immobilière »
- « vivre à Troyes », « vivre à Romilly-sur-Seine », « habiter dans l'Aube »

Seules les questions servent. Les réponses affichées ne sont pas des sources.

## 8 premiers articles (4 semaines)
| N° | Titre de travail | Type |
|---|---|---|
| 1 | Prix des maisons à Romilly-sur-Seine : les ventes réelles | Marché (données DVF) |
| 2 | Vivre à Romilly-sur-Seine : écoles, gare, commerces | Ville |
| 3 | Vendre sa maison dans l'Aube : les étapes | Guide |
| 4 | Habiter à Nogent-sur-Seine : ce qu'il faut savoir | Ville |
| 5 | Diagnostics obligatoires avant de vendre | Guide |
| 6 | Quelle pièce pour faire du sport à la maison ? (lien GymLeague) | Vie à la maison |
| 7 | Acheter à Méry-sur-Seine ou Maizières : que choisir ? | Ville |
| 8 | Pourquoi une estimation en ligne peut se tromper | Estimation |

Les titres seront ajustés avec les questions AlsoAsked.

## Pages communes (gain rapide, sans développement)
`content/sector.json` contient déjà les communes. Seule Romilly est publiée.
À rédiger puis passer à `"publie": true` : Nogent-sur-Seine, Saint-Parres-aux-Tertres, Maizières-la-Grande-Paroisse, Méry-sur-Seine, Troyes.
Vérifier aussi `storage/content/` : il peut remplacer ce contenu.

## Article sport
- Un seul lien vers gymleague.fr, en disant que les deux sites sont liés.
- Accord de Claire nécessaire.
- Effet SEO modeste : c-claire.fr a une notoriété Ahrefs de 0/100.

## Écrire un article
1. Copier `content/blog/_modele.json` vers `content/blog/<adresse-de-l-article>.json`.
2. Au moins une question (finit par « ? ») avec sa réponse, sinon l'article reste invisible.
3. Contrôler : `php bin/blog-check.php`.
4. Après accord de Claire : `"publie": true`. Une date future attend ce jour-là.

## Développement
- Fait (branche `feat/blog`) : git, pages `/blog`, sitemap, données structurées. Tests : `php tests/blog.php`.
- En ligne depuis le 2026-12-13 (code seul, aucun article). Pour publier : relecture de Claire, `"publie": true`, puis envoyer le fichier dans `content/blog/` sur le serveur.
- Reste : publier les articles, Google Search Console.
