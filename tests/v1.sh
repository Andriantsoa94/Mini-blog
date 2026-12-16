#!/usr/bin/env bash
set -euo pipefail
BASE="${1:-http://localhost:8000}/api/v1"
OUT="${2:-/tmp/v1}"
mkdir -p "$OUT"

curl -s -i "$BASE/commandes" | sed -n '1p;/^{\|^\[/p' > "$OUT/liste.txt"
curl -s -i "$BASE/commandes/5" | sed -n '1p;/^{\|^\[/p' > "$OUT/un_element.txt"
curl -s -i "$BASE/commandes/99999" | sed -n '1p;/^{\|^\[/p' > "$OUT/inexistant_404.txt"

reponse=$(curl -s -i -X POST "$BASE/commandes" -H "Content-Type: application/json" \
    -d '{"idUser":3,"client":"bob","montant":0,"statut":"validated","date":"2026-12-15","lignes":[{"idProduct":2,"quantite":3}]}')
echo "$reponse" | sed -n '1p' > "$OUT/creation.txt"
id=$(echo "$reponse" | grep -i '^Location:' | grep -o '[0-9]*' | tail -1)

curl -s -i -X POST "$BASE/commandes" -H "Content-Type: application/json" \
    -d '{"client":"bob","montant":10,"statut":"payee"}' | sed -n '1p;/^{\|^\[/p' > "$OUT/validation_400.txt"

curl -s -i -X DELETE "$BASE/commandes/$id" | sed -n '1p' > "$OUT/suppression.txt"
curl -s -i -X DELETE "$BASE/commandes/$id" | sed -n '1p;/^{\|^\[/p' > "$OUT/suppression_404.txt"

for f in "$OUT"/*.txt; do echo "== $(basename "$f")"; cat "$f"; done
