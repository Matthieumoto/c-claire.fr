#!/bin/sh
# Génère les images de l'e-mail et des téléphones (anti-collecte : ces coordonnées
# ne sont jamais écrites en texte dans les pages publiques).
# Usage : FONT=/chemin/Inter_500Medium.ttf sh bin/contact-images.sh
# À relancer si contact.email, contact.telephone ou agence.telephone changent dans content/site.json.
set -eu
cd "$(dirname "$0")/.."
FONT="${FONT:-/System/Library/Fonts/Supplemental/Arial.ttf}"
val() { php -r 'echo json_decode(file_get_contents("content/site.json"), true)'"$1"';'; }
OUT=public/assets/img/contact
mkdir -p "$OUT"
render() { # $1 = texte, $2 = couleur, $3 = fichier
  magick -background none -fill "$2" -font "$FONT" -pointsize 96 label:"$1" -trim +repage \
    -bordercolor none -border 6 -strip "$OUT/$3"
}
for pair in "email|$(val '["contact"]["email"]')" "tel-claire|$(val '["contact"]["telephone"]')" "tel-agence|$(val '["agence"]["telephone"]')"; do
  name="${pair%%|*}"; text="${pair#*|}"
  render "$text" '#121327' "$name-encre.png"
  render "$text" '#FCFAF8' "$name-clair.png"
done
echo "OK : $(ls "$OUT" | wc -l | tr -d ' ') images dans $OUT"
