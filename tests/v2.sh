#!/usr/bin/env bash
set -euo pipefail
BASE="${1:-http://localhost:8000}"

check() {
    local name="$1" expected="$2" url="$3"
    local code
    code=$(curl -s -o /tmp/v2_"$name".json -w "%{http_code}" "$BASE$url")
    echo "[$name] GET $url -> HTTP $code (attendu $expected)"
    [ "$code" = "$expected" ]
}

check liste        200 "/api/v2/commandes?page=1&limite=5"
check filtre       200 "/api/v2/commandes?statut=validated"
check un_element   200 "/api/v2/commandes/1"
check inconnu_404  404 "/api/v2/commandes/99999"
check statut_400   400 "/api/v2/commandes?statut=inconnu"
check limite_400   400 "/api/v2/commandes?limite=500"
echo "OK : tests v2"
