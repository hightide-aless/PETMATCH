#!/bin/sh
set -eu

if [ -n "${SESSION_REDIS_HOST:-}" ]; then
    redis_scheme=tcp
    if [ "${SESSION_REDIS_TLS:-0}" = "1" ]; then
        redis_scheme=tls
    fi

    redis_uri="${redis_scheme}://${SESSION_REDIS_HOST}:${SESSION_REDIS_PORT:-6379}"
    query="prefix=petmatch%3Asession%3A"

    if [ -n "${SESSION_REDIS_PASSWORD:-}" ]; then
        encoded_password=$(php -r 'echo rawurlencode(getenv("SESSION_REDIS_PASSWORD"));')
        query="${query}&auth=${encoded_password}"
    fi

    if [ -n "${SESSION_REDIS_DATABASE:-}" ]; then
        case "$SESSION_REDIS_DATABASE" in
            *[!0-9]*)
                echo "SESSION_REDIS_DATABASE must be a non-negative integer." >&2
                exit 1
                ;;
        esac
        query="${query}&database=${SESSION_REDIS_DATABASE}"
    fi

    redis_uri="${redis_uri}?${query}"
    escaped_uri=$(printf '%s' "$redis_uri" | sed 's/\\/\\\\/g; s/"/\\"/g')
    printf 'session.save_handler = redis\nsession.save_path = "%s"\n' "$escaped_uri" \
        > /usr/local/etc/php/conf.d/zz-petmatch-session.ini
fi

exec docker-php-entrypoint "$@"