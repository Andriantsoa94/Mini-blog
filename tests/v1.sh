#!/usr/bin/env bash
set -euo pipefail
BASE="${1:-http://localhost:8000}"
OUT="${2:-/tmp}"

check() {
    local name="$1" expected="$2" method="$3" url="$4" body="${5:-}"
    local code
    if [ -n "$body" ]; then
        code=$(curl -s -o "$OUT/v1_${name}.json" -w "%{http_code}" -X "$method" -H "Content-Type: application/json" -d "$body" "$BASE$url")
    else
        code=$(curl -s -o "$OUT/v1_${name}.json" -w "%{http_code}" -X "$method" "$BASE$url")
    fi
    echo "[$name] $method $url -> HTTP $code (attendu $expected)"
    [ "$code" = "$expected" ]
}

check liste        200 GET    /api/v1/commandes
check un_element   200 GET    /api/v1/commandes/1
check inconnu_404  404 GET    /api/v1/commandes/99999
check route_404    404 GET    /api/v1/inconnu
check v9_404       404 GET    /api/v9/commandes
check creation     201 POST   /api/v1/commandes '{"idUser":2}'
check valid_400    400 POST   /api/v1/commandes '{}'
check suppression  204 DELETE /api/v1/commandes/1
echo "OK : non-régression v1"
