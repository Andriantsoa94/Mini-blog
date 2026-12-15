#!/usr/bin/env bash
# Preuve du « zéro doublon » (étape 4) : on envoie DEUX FOIS exactement la même création de produit,
# comme le fait « Réessayer » quand la réponse s'est perdue, et on compte les produits créés.
#
# Prérequis : le serveur tourne (composer start) et la base est celle du seed (compte alice / alice1234).
# Usage    : bash scripts/preuve-doublon.sh            (adresse par défaut http://localhost:8000)
#            BASE=http://localhost:8080 bash scripts/preuve-doublon.sh
set -euo pipefail
cd "$(dirname "$0")/.."

BASE="${BASE:-http://localhost:8000}"
NOM="Produit preuve doublon $(date +%s)"
JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT

# Extrait la valeur d'un champ caché du HTML lu sur l'entrée standard : champ csrf   ou   champ _token
champ() { grep -o "name=\"$1\" value=\"[^\"]*\"" | head -1 | sed 's/.*value="//; s/"$//'; }
curl_s() { curl -s -b "$JAR" -c "$JAR" "$@"; }

# 1. Connexion (le formulaire de connexion a deux jetons : csrf et _token)
page="$(curl_s "$BASE/login")"
curl_s -o /dev/null \
  --data-urlencode "csrf=$(echo "$page" | champ csrf)" --data-urlencode "_token=$(echo "$page" | champ _token)" \
  --data-urlencode "nom=alice" --data-urlencode "pwd=alice1234" "$BASE/login"

# 2. Formulaire « Nouveau produit » : un jeton à usage unique est généré pour cet affichage
page="$(curl_s "$BASE/produits/nouveau")"
CSRF="$(echo "$page" | champ csrf)"
TOKEN="$(echo "$page" | champ _token)"
[ -n "$CSRF" ] && [ -n "$TOKEN" ] || { echo "ÉCHEC : formulaire introuvable (connexion refusée ?)"; exit 1; }

# 3. Le même envoi, deux fois (en-tête X-Form-Fetch : le serveur répond en JSON, comme pour le navigateur)
envoyer() {
  curl_s -H 'X-Form-Fetch: 1' \
    -F "csrf=$CSRF" -F "_token=$TOKEN" -F "name=$NOM" -F "price=1000" -F "stock=3" -F "idCategory=" \
    -F "image=@public/images/1.jpg;type=image/jpeg" "$BASE/produits/nouveau"
}
echo "Envoi 1 : $(envoyer)"
echo "Envoi 2 : $(envoyer)    <- même jeton : rejeu"

# 4. Le message affiché à l'utilisateur après le 2ᵉ envoi, puis le nombre de produits en base
curl_s "$BASE/mes-produits" | grep -o "Cette demande a déjà été enregistrée\." | head -1 || true
NB="$(NOM="$NOM" php -r '$db = new PDO("sqlite:app/database.sqlite"); $s = $db->prepare("SELECT COUNT(*) FROM Ev_products WHERE name = ?"); $s->execute([getenv("NOM")]); echo $s->fetchColumn();')"
echo "Produits « $NOM » en base : $NB"

# 5. Nettoyage par l'application (suppression logique, dans la corbeille)
ID="$(NOM="$NOM" php -r '$db = new PDO("sqlite:app/database.sqlite"); $s = $db->prepare("SELECT MIN(id) FROM Ev_products WHERE name = ?"); $s->execute([getenv("NOM")]); echo $s->fetchColumn();')"
[ -n "$ID" ] && curl_s -o /dev/null --data-urlencode "csrf=$CSRF" "$BASE/produit/$ID/supprimer" || true

if [ "$NB" = "1" ]; then echo "OK : un seul produit créé malgré deux envois."; else echo "ÉCHEC : $NB produits créés."; exit 1; fi
