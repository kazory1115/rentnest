#!/bin/sh
set -eu
php -r '
    $url = getenv("APP_URL");
    $key = getenv("APP_KEY");
    if (!filter_var($url, FILTER_VALIDATE_URL) ||
        !preg_match("~^https://[a-z0-9.-]+(:[0-9]+)?$~iD", $url)) {
        fwrite(STDERR, "Expected an HTTPS origin without a path in RENTNEST_URL.\n");
        exit(1);
    }
    if (!str_starts_with($key, "base64:") || strlen(base64_decode(substr($key, 7), true)) !== 32) {
        fwrite(STDERR, "Expected a base64-encoded 32-byte RENTNEST_APP_KEY.\n");
        exit(1);
    }
'
exec docker-php-entrypoint "$@"
