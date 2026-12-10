#!/usr/bin/env bash
# Vérifie le service du guide sous /aide par Caddy.
# Usage : docs/scripts/smoke-aide.sh <url-de-base>   (ex. https://localhost)
set -u

BASE="${1:-}"
if [ -z "$BASE" ]; then
  echo "Usage : $0 <url-de-base>" >&2
  exit 2
fi
BASE="${BASE%/}"

fail=0
ok() { echo "OK   $1"; }
ko() { echo "FAIL $1"; fail=1; }

status() { curl -k -s -o /dev/null -w '%{http_code}' "$BASE$1"; }
body() { curl -k -s "$BASE$1"; }

expect_status() {
  local path="$1" want="$2" got
  got="$(status "$path")"
  if [ "$got" = "$want" ]; then ok "$path -> $got"; else ko "$path -> $got (attendu $want)"; fi
}

# /aide -> 301 vers /aide/
got="$(curl -k -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE/aide")"
case "$got" in
  "301 "*"/aide/") ok "/aide -> $got" ;;
  *) ko "/aide -> $got (attendu 301 vers /aide/)" ;;
esac

# /aide/ -> 200 + « FraisZen »
expect_status /aide/ 200
body /aide/ | grep -q 'FraisZen' && ok "/aide/ contient FraisZen" || ko "/aide/ ne contient pas FraisZen"

# Pages du guide : avec/sans slash, avec .html ; pas l'application Vue
for path in /aide/guide/demarrer /aide/guide/demarrer/ /aide/guide/demarrer.html; do
  expect_status "$path" 200
  # Les deux pages ont <div id="app"> : on distingue par la balise generator de VitePress.
  if body "$path" | grep -q 'content="VitePress'; then
    ok "$path est une page du guide"
  else
    ko "$path n'est pas une page du guide (application Vue ?)"
  fi
done

# 404 : statut 404 et contenu du 404.html du guide
expect_status /aide/page-inconnue 404
if body /aide/page-inconnue | grep -q '<title>404 | FraisZen'; then
  ok "/aide/page-inconnue renvoie le 404.html du guide"
else
  ko "/aide/page-inconnue ne renvoie pas le 404.html du guide"
fi

# Le contenu de dev n'est jamais servi
expect_status /aide/dev/architecture 404

# Non-régression
expect_status /calendar 200
if body /calendar | grep -q 'content="VitePress'; then
  ko "/calendar renvoie le guide"
elif body /calendar | grep -q '<div id="app">'; then
  ok "/calendar est l'application Vue"
else
  ko "/calendar n'est pas l'application Vue"
fi
expect_status /api/auth/me 401

exit "$fail"
