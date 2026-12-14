#!/bin/sh
# with-secrets — lance une commande avec les secrets de production lus dans Infisical.
#
# Usage : with-secrets <commande> [arguments…]
#
# Point d'entrée de l'image de prod (ENTRYPOINT ["with-secrets", "docker-entrypoint"]), et à préfixer
# aux commandes lancées à la main qui ont besoin des secrets :
#   docker exec -it <conteneur> with-secrets php bin/console app:create-admin
#
# Comportement, selon INFISICAL_UNIVERSAL_AUTH_CLIENT_ID, INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET et
# INFISICAL_PROJECT_ID (une variable vide compte comme absente) :
#   - aucune des trois : repli, la commande démarre avec l'environnement du conteneur tel quel ;
#   - une partie seulement : échec, la configuration est incomplète ;
#   - les trois : authentification (Machine Identity, Universal Auth) puis `infisical run`, qui injecte
#     les secrets de l'environnement INFISICAL_ENVIRONMENT (défaut : prod), racine et sous-dossiers compris
#     (les noms doivent être uniques dans tout l'environnement). Si Infisical est injoignable
#     ou refuse l'authentification, échec : le conteneur ne démarre jamais sans ses secrets.
#     INFISICAL_DOMAIN (ou l'ancien nom INFISICAL_API_URL) est alors obligatoire.
#
# Le jeton et le client secret sont retirés de l'environnement avant de lancer la commande : l'application
# ne les voit pas. Le jeton passe par l'environnement de la CLI, jamais par ses arguments (visibles avec ps).
# Voir docs/dev/deploiement/deployment.md, section « Secrets (Infisical) ».
set -eu

log() {
	printf 'with-secrets: %s\n' "$*" >&2
}

fail() {
	log "ERREUR : $*"
	exit 1
}

[ "$#" -gt 0 ] || fail 'usage : with-secrets <commande> [arguments…]'

# Second passage, lancé par `infisical run` : les secrets sont dans l'environnement.
if [ "${WITH_SECRETS_STAGE:-}" = 'loaded' ]; then
	unset WITH_SECRETS_STAGE INFISICAL_TOKEN INFISICAL_UNIVERSAL_AUTH_ACCESS_TOKEN \
		INFISICAL_UNIVERSAL_AUTH_CLIENT_ID INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET

	# Infisical ne stocke qu'un secret Mercure : le hub (Caddy) et Symfony doivent signer avec la même clé.
	if [ -n "${MERCURE_JWT_SECRET:-}" ]; then
		MERCURE_PUBLISHER_JWT_KEY="$MERCURE_JWT_SECRET"
		MERCURE_SUBSCRIBER_JWT_KEY="$MERCURE_JWT_SECRET"
		export MERCURE_PUBLISHER_JWT_KEY MERCURE_SUBSCRIBER_JWT_KEY
	fi

	exec "$@"
fi

configured=0
missing=''
for name in INFISICAL_UNIVERSAL_AUTH_CLIENT_ID INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET INFISICAL_PROJECT_ID; do
	eval "value=\${$name:-}"
	if [ -n "$value" ]; then
		configured=$((configured + 1))
	else
		missing="$missing $name"
	fi
done
unset value

if [ "$configured" -eq 0 ]; then
	log "Infisical non configuré : démarrage avec les variables d'environnement du conteneur."
	exec "$@"
fi

[ -z "$missing" ] || fail "configuration Infisical incomplète, variable(s) vide(s) ou absente(s) :$missing"

command -v infisical >/dev/null 2>&1 || fail "CLI infisical introuvable dans l'image."

# Sans domaine, la CLI viserait Infisical Cloud et y enverrait les identifiants : on exige l'instance.
domain="${INFISICAL_DOMAIN:-${INFISICAL_API_URL:-}}"
[ -n "$domain" ] || fail "INFISICAL_DOMAIN vide ou absente : adresse de l'instance Infisical requise."
environment="${INFISICAL_ENVIRONMENT:-prod}"
log "lecture des secrets dans Infisical ($domain, environnement $environment)"

# Les identifiants sont lus par la CLI dans l'environnement ; son stderr (sans secret) reste dans les logs.
if ! token="$(infisical login --method=universal-auth --silent --plain)"; then
	fail "authentification Infisical impossible auprès de $domain (instance injoignable ou identifiants refusés). Le conteneur ne démarre pas sans ses secrets."
fi
[ -n "$token" ] || fail "authentification Infisical : jeton vide renvoyé par $domain."

unset INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET
INFISICAL_TOKEN="$token"
WITH_SECRETS_STAGE=loaded
export INFISICAL_TOKEN WITH_SECRETS_STAGE
unset token

# --recursive : secrets de la racine et de tous les sous-dossiers (ex. /Stripe) ; deux secrets de même nom dans
# deux dossiers différents : un seul serait injecté, sans avertissement.
# --expand=false : les valeurs sont injectées telles quelles (sinon un « $ » dans un secret serait interprété).
# Si la lecture échoue (projet, environnement ou droits), `infisical run` sort en erreur sans lancer la commande.
exec infisical run --projectId "$INFISICAL_PROJECT_ID" --env "$environment" --recursive --expand=false -- "$0" "$@"
