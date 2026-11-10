#!/bin/sh
set -e

# What this container runs (docker/services/): all = everything in one container, as self-hosted; web = the site;
# worker = queue worker and scheduler, with /up only; migrate = the migrations, then exit with their status
CONTAINER_ROLE=${CONTAINER_ROLE:-all}
case "$CONTAINER_ROLE" in
    all) SERVICES="cron caddy php-fpm queue-worker" ;;
    web) SERVICES="caddy php-fpm" ;;
    worker) SERVICES="queue-worker scheduler caddy-worker" ;;
    migrate) SERVICES="" ;;
    *)
        echo "CONTAINER_ROLE must be all, web, worker or migrate." >&2
        exit 1
        ;;
esac

# Split roles have no volume to keep a generated key in, so each instance would make its own
if [ "$CONTAINER_ROLE" != "all" ] && [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY must be set for the web, worker and migrate roles." >&2
    exit 1
fi

# Cloud Run sets PORT
SERVER_PORT=${PORT:-${SERVER_PORT:-8080}}
export SERVER_PORT

# Thumbnails and favicons in a bucket (PUBLIC_STORAGE_DISK=s3) need complete settings, and pages load them from the
# origin of PUBLIC_STORAGE_URL, by default <endpoint>/<bucket> as in config/filesystems.php
STORAGE_IMG_SOURCE=""
case "${PUBLIC_STORAGE_DISK:-local}" in
    local) ;;
    s3)
        for name in PUBLIC_STORAGE_BUCKET PUBLIC_STORAGE_KEY PUBLIC_STORAGE_SECRET; do
            eval "value=\${$name:-}"
            if [ -z "$value" ]; then
                echo "PUBLIC_STORAGE_DISK=s3 needs $name." >&2
                exit 1
            fi
        done
        storage_endpoint=${PUBLIC_STORAGE_ENDPOINT:-https://storage.googleapis.com}
        storage_url=${PUBLIC_STORAGE_URL:-${storage_endpoint%/}/${PUBLIC_STORAGE_BUCKET}}
        STORAGE_IMG_SOURCE=" $(printf '%s' "$storage_url" | sed -E 's#^([A-Za-z][A-Za-z0-9+.-]*://[^/]+).*#\1#')"
        ;;
    *)
        echo "PUBLIC_STORAGE_DISK must be local or s3." >&2
        exit 1
        ;;
esac

# Builds CSP_HEADER for the Caddyfile from the base policy and CSP_EXTRA ("; directive value; ...").
# A directive in CSP_EXTRA replaces the base directive of the same name, new ones are appended.
# X-Frame-Options is dropped when CSP_EXTRA sets frame-ancestors, so framing can be allowed.
build_csp_header() {
    base="default-src 'self'; script-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:${STORAGE_IMG_SOURCE}; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
    extra=""
    extra_names=" "
    policy=""

    set -f
    old_ifs=$IFS
    IFS=';'
    for directive in ${CSP_EXTRA:-}; do
        directive=$(printf '%s' "$directive" | sed 's/^[[:space:]]*//; s/[[:space:]]*$//')
        [ -n "$directive" ] || continue
        extra="${extra}; ${directive}"
        extra_names="${extra_names}${directive%% *} "
    done
    for directive in $base; do
        directive=${directive# }
        case "$extra_names" in
            *" ${directive%% *} "*) ;;
            *) policy="${policy}; ${directive}" ;;
        esac
    done
    IFS=$old_ifs
    set +f

    policy="${policy}${extra}"
    CSP_HEADER=${policy#; }
    case "$extra_names" in
        *" frame-ancestors "*) X_FRAME_OPTIONS_HEADER="-X-Frame-Options" ;;
        *) X_FRAME_OPTIONS_HEADER='X-Frame-Options "DENY"' ;;
    esac
    export CSP_HEADER X_FRAME_OPTIONS_HEADER
}

build_csp_header

# Prints the policy $1 with the sources $3 added to directive $2, which is appended when the policy lacks it.
add_csp_sources() {
    result=""
    found=""
    set -f
    old_ifs=$IFS
    IFS=';'
    for directive in $1; do
        directive=$(printf '%s' "$directive" | sed 's/^[[:space:]]*//; s/[[:space:]]*$//')
        [ -n "$directive" ] || continue
        if [ "${directive%% *}" = "$2" ]; then
            directive="${directive} $3"
            found=1
        fi
        result="${result}; ${directive}"
    done
    IFS=$old_ifs
    set +f
    [ -n "$found" ] || result="${result}; $2 $3"
    printf '%s' "${result#; }"
}

# The billing checkout page (/billing/pay, see the Caddyfile) additionally allows what Paddle.js needs: its script
# from Paddle's CDN, the checkout frame and its API calls. Paddle publishes no CSP list; these are the documented
# script origin and the checkout hosts, verified in the sandbox check. CSP_EXTRA is already applied.
PADDLE_SCRIPT_SOURCES="https://cdn.paddle.com"
PADDLE_FRAME_SOURCES="https://buy.paddle.com https://sandbox-buy.paddle.com"
PADDLE_CONNECT_SOURCES="https://*.paddle.com"
CSP_BILLING_HEADER=$(add_csp_sources "$CSP_HEADER" script-src "$PADDLE_SCRIPT_SOURCES")
CSP_BILLING_HEADER=$(add_csp_sources "$CSP_BILLING_HEADER" frame-src "$PADDLE_FRAME_SOURCES")
CSP_BILLING_HEADER=$(add_csp_sources "$CSP_BILLING_HEADER" connect-src "$PADDLE_CONNECT_SOURCES")
export CSP_BILLING_HEADER

case "${DB_CONNECTION:-sqlite}" in
    sqlite | pgsql) ;;
    *) echo "DB_CONNECTION must be sqlite or pgsql." >&2; exit 1 ;;
esac

# Caddy trusts the same proxies as Laravel (TRUSTED_PROXIES), so it keeps their X-Forwarded-* headers
case "${TRUSTED_PROXIES:-}" in
    "") CADDY_TRUSTED_PROXIES="private_ranges" ;;
    "*" | "**") CADDY_TRUSTED_PROXIES="0.0.0.0/0 ::/0" ;;
    *) CADDY_TRUSTED_PROXIES=$(printf '%s' "$TRUSTED_PROXIES" | tr ',' ' ') ;;
esac
export CADDY_TRUSTED_PROXIES

# Move to app directory
cd /app || exit

# Setup
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p /app/storage/database
    touch /app/storage/database/database.sqlite
fi
mkdir -p /app/storage/framework/cache
mkdir -p /app/storage/framework/sessions
mkdir -p /app/storage/framework/testing
mkdir -p /app/storage/framework/views

# APP_KEY per installation: from the environment, else from the storage volume, else generated once and kept there.
# Sessions and remember cookies then survive image updates.
if [ -z "${APP_KEY:-}" ]; then
    if [ -s /app/storage/app.key ]; then
        APP_KEY=$(cat /app/storage/app.key)
    else
        APP_KEY=$(php85 artisan key:generate --show)
        (umask 077 && printf '%s' "$APP_KEY" > /app/storage/app.key)
    fi
    export APP_KEY
fi

if [ "${PUBLIC_STORAGE_DISK:-local}" = "local" ]; then
    php85 artisan storage:link
fi
if [ "$CONTAINER_ROLE" = "migrate" ]; then
    exec php85 artisan migrate --force
fi
# Split deployments migrate once per release with the migrate role, not in every instance
if [ "$CONTAINER_ROLE" = "all" ]; then
    php85 artisan migrate --force
fi
php85 artisan config:cache
php85 artisan view:cache

# Set runtime permissions
chown -R www /app

# Run supervisord with the role's programs
{
    cat /app/docker/services.conf
    printf '\n[include]\nfiles ='
    for service in $SERVICES; do
        printf ' /app/docker/services/%s.conf' "$service"
    done
    printf '\n'
} > /tmp/supervisord.conf
supervisord -c /tmp/supervisord.conf
