#syntax=docker/dockerfile:1

# Versions
FROM dunglas/frankenphp:1-php8.5 AS frankenphp_upstream

# The different stages of this Dockerfile are meant to be built into separate images
# https://docs.docker.com/build/building/multi-stage/#stop-at-a-specific-build-stage
# https://docs.docker.com/reference/compose-file/build/#target


# Base FrankenPHP image
FROM frankenphp_upstream AS frankenphp_base

SHELL ["/bin/bash", "-euxo", "pipefail", "-c"]

WORKDIR /app

VOLUME /app/var/

# persistent deps
# hadolint ignore=DL3008
RUN <<-EOF
	apt-get update
	apt-get install -y --no-install-recommends \
		file \
		git \
		make \
		poppler-utils \
		tesseract-ocr \
		tesseract-ocr-eng \
		tesseract-ocr-fra
	install-php-extensions \
		@composer \
		apcu \
		intl \
		opcache \
		pcntl \
		sockets \
		zip
	rm -rf /var/lib/apt/lists/*
EOF

# https://getcomposer.org/doc/03-cli.md#composer-allow-superuser
ENV COMPOSER_ALLOW_SUPERUSER=1

ENV PHP_INI_SCAN_DIR=":$PHP_INI_DIR/app.conf.d"

###> recipes ###
###> doctrine/doctrine-bundle ###
RUN install-php-extensions pdo_mysql
###< doctrine/doctrine-bundle ###
###< recipes ###

COPY --link frankenphp/conf.d/10-app.ini $PHP_INI_DIR/app.conf.d/
COPY --link --chmod=755 frankenphp/docker-entrypoint.sh /usr/local/bin/docker-entrypoint
COPY --link frankenphp/Caddyfile /etc/frankenphp/Caddyfile

ENTRYPOINT ["docker-entrypoint"]

HEALTHCHECK --start-period=60s CMD ["php", "-r", "exit(false === @file_get_contents('http://localhost:2019/metrics', context: stream_context_create(['http' => ['timeout' => 5]])) ? 1 : 0);"]
CMD [ "frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile" ]

# Dev FrankenPHP image
FROM frankenphp_base AS frankenphp_dev

ENV APP_ENV=dev
ENV XDEBUG_MODE=off
ENV FRANKENPHP_WORKER_CONFIG=watch

# dev dependencies
# hadolint ignore=DL3008
RUN <<-EOF
	mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
	apt-get update
	apt-get install -y --no-install-recommends \
		aggregate \
		curl \
		dnsmasq \
		dnsutils \
		iproute2 \
		ipset \
		iptables \
		jq \
		nodejs \
		npm \
		sudo
	install-php-extensions xdebug
	rm -rf /var/lib/apt/lists/*
	useradd -m -s /bin/bash nonroot
	echo "nonroot ALL=(ALL) NOPASSWD:ALL" > /etc/sudoers.d/nonroot
	git config --system --add safe.directory /app
EOF

COPY --link frankenphp/conf.d/20-app.dev.ini $PHP_INI_DIR/app.conf.d/

CMD [ "frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--watch" ]

# Frontend builder
FROM node:22-alpine AS frontend_builder

WORKDIR /app/frontend

COPY frontend/package*.json ./
RUN npm ci --prefer-offline

COPY frontend/ ./
# vite outDir is '../public/app' relative to /app/frontend → outputs to /app/public/app
RUN npm run build

# Docs builder (public user guide served under /aide/)
FROM node:22-alpine AS docs_builder

WORKDIR /app/docs

ENV PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1

COPY docs/package*.json ./
RUN npm ci --prefer-offline

COPY docs/ ./
# Node >= 22.18 is required to run .ts scripts natively; check:public fails if anything but the guide is in the output
RUN node --version && npm run build:public && npm run check:public

# Infisical CLI: reads the production secrets at startup (frankenphp/with-secrets.sh)
# Pinned version and SHA-256 (the releases are not signed). To upgrade: change the version and both checksums,
# computed with `sha256sum` on cli_<version>_linux_{amd64,arm64}.tar.gz from https://github.com/Infisical/cli/releases
FROM frankenphp_upstream AS infisical_cli

SHELL ["/bin/bash", "-euxo", "pipefail", "-c"]

ARG TARGETARCH
ARG INFISICAL_CLI_VERSION=0.45.21
ARG INFISICAL_CLI_SHA256_AMD64=c3e83edb928eb6dacdd00b8ae224a4040ce652d9ba4f227829776c7243d663b4
ARG INFISICAL_CLI_SHA256_ARM64=c88e526e7f4169737962c407fb6d5e906a726d24e54ec29c6942e495af60ee3a

RUN <<-EOF
	case "$TARGETARCH" in
		amd64) sha256="$INFISICAL_CLI_SHA256_AMD64" ;;
		arm64) sha256="$INFISICAL_CLI_SHA256_ARM64" ;;
		*) echo "Unsupported architecture for the Infisical CLI: $TARGETARCH" >&2; exit 1 ;;
	esac
	curl -fsSL -o /tmp/infisical.tar.gz \
		"https://github.com/Infisical/cli/releases/download/v${INFISICAL_CLI_VERSION}/cli_${INFISICAL_CLI_VERSION}_linux_${TARGETARCH}.tar.gz"
	echo "${sha256}  /tmp/infisical.tar.gz" | sha256sum -c -
	tar -xzf /tmp/infisical.tar.gz -C /usr/local/bin infisical
	rm /tmp/infisical.tar.gz
	infisical --version
EOF

# Builder for the prod FrankenPHP image
FROM frankenphp_base AS frankenphp_prod_builder

ENV APP_ENV=prod

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --link frankenphp/conf.d/20-app.prod.ini $PHP_INI_DIR/app.conf.d/

# prevent the reinstallation of vendors at every changes in the source code
COPY --link composer.* symfony.* ./
RUN composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

# copy sources — explicit dest required: COPY src/ dest/ copies *contents* of src into dest
COPY --link bin/ ./bin/
COPY --link config/ ./config/
COPY --link migrations/ ./migrations/
COPY --link public/ ./public/
COPY --link src/ ./src/
COPY --link templates/ ./templates/
# inject pre-built Vue app (outDir: ../public/app relative to frontend/)
COPY --from=frontend_builder /app/public/app ./public/app
# inject pre-built public guide (served under /aide/)
COPY --from=docs_builder /app/docs/.vitepress/dist ./public/aide

RUN <<-EOF
	mkdir -p var/cache var/log var/share
	composer dump-autoload --classmap-authoritative --no-dev --no-scripts
	printf '<?php return ["APP_ENV" => "prod", "APP_DEBUG" => "0"];' > .env.local.php
	chmod +x bin/console; sync
EOF

# Collect shared libraries needed by FrankenPHP and PHP extensions
# hadolint ignore=DL3008,SC3054,DL4006
RUN <<-'EOF'
	apt-get update
	apt-get install -y --no-install-recommends libtree
	mkdir -p /tmp/libs
	BINARIES=(frankenphp php file)
	for target in $(printf '%s\n' "${BINARIES[@]}" | xargs -I{} which {}) \
		$(find "$(php -r 'echo ini_get("extension_dir");')" -maxdepth 2 -name "*.so"); do
		libtree -pv "$target" 2>/dev/null | grep -oP '(?:── )\K/\S+(?= \[)' | while IFS= read -r lib; do
			[ -f "$lib" ] && cp -n "$lib" /tmp/libs/
		done
	done
	sed -i 's/opcache.preload_user = root/opcache.preload_user = www-data/' "$PHP_INI_DIR/app.conf.d/20-app.prod.ini"
	rm -rf /var/lib/apt/lists/*
EOF

# Prod FrankenPHP image
FROM debian:13-slim AS frankenphp_prod

SHELL ["/bin/bash", "-euxo", "pipefail", "-c"]

ENV APP_ENV=prod
ENV PHP_INI_SCAN_DIR=":/usr/local/etc/php/app.conf.d"

COPY --from=frankenphp_prod_builder /usr/local/bin/frankenphp /usr/local/bin/frankenphp
COPY --from=frankenphp_prod_builder /usr/local/bin/php /usr/local/bin/php
COPY --from=frankenphp_prod_builder /usr/local/bin/docker-php-entrypoint /usr/local/bin/docker-php-entrypoint
COPY --from=frankenphp_prod_builder /usr/local/lib/php/extensions /usr/local/lib/php/extensions
COPY --from=frankenphp_prod_builder /tmp/libs /usr/lib

COPY --from=frankenphp_prod_builder /usr/local/etc/php/conf.d /usr/local/etc/php/conf.d
COPY --from=frankenphp_prod_builder /usr/local/etc/php/php.ini /usr/local/etc/php/php.ini
COPY --from=frankenphp_prod_builder /usr/local/etc/php/app.conf.d /usr/local/etc/php/app.conf.d

COPY --from=frankenphp_prod_builder /etc/frankenphp/Caddyfile /etc/frankenphp/Caddyfile

# CA certificates, OpenSSL config (required for key generation), file/libmagic for Symfony MIME type detection
COPY --from=frankenphp_prod_builder /etc/ssl/certs/ca-certificates.crt /etc/ssl/certs/ca-certificates.crt
COPY --from=frankenphp_prod_builder /etc/ssl/openssl.cnf /etc/ssl/openssl.cnf
COPY --from=frankenphp_prod_builder /usr/bin/file /usr/bin/file
COPY --from=frankenphp_prod_builder /usr/lib/file/magic.mgc /usr/lib/file/magic.mgc

ENV XDG_CONFIG_HOME=/config XDG_DATA_HOME=/data

# hadolint ignore=DL3008
RUN <<-EOF
	apt-get update
	apt-get install -y --no-install-recommends openssl poppler-utils tesseract-ocr tesseract-ocr-eng tesseract-ocr-fra
	rm -rf /var/lib/apt/lists/*
	mkdir -p /data/caddy /config/caddy
	chown -R www-data:www-data /data /config
	# Remove setuid/setgid bits
	find / -perm /6000 -type f -exec chmod a-s {} + 2>/dev/null || true
EOF

COPY --link --exclude=var --from=frankenphp_prod_builder /app /app
COPY --chown=www-data:www-data --from=frankenphp_prod_builder /app/var /app/var

# jwt dir must be writable by www-data so the entrypoint can write the keypair on first start
RUN mkdir -p /app/config/jwt && chown www-data:www-data /app/config/jwt

COPY --link --chmod=755 frankenphp/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

# Production secrets: read from Infisical when the INFISICAL_* variables are set, otherwise plain environment
# (see frankenphp/with-secrets.sh and docs/dev/deploiement/deployment.md)
COPY --link --from=infisical_cli /usr/local/bin/infisical /usr/local/bin/infisical
COPY --link --chmod=755 frankenphp/with-secrets.sh /usr/local/bin/with-secrets
ENV INFISICAL_DISABLE_TELEMETRY=1

VOLUME /app/var/

USER 33:33

WORKDIR /app

ENTRYPOINT ["with-secrets", "docker-entrypoint"]

HEALTHCHECK --start-period=60s CMD ["php", "-r", "exit(false === @file_get_contents('http://localhost:2019/metrics', context: stream_context_create(['http' => ['timeout' => 5]])) ? 1 : 0);"]
CMD [ "frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile" ]
