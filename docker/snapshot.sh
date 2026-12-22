#!/bin/sh
# Run from the repository root on the Compose host, with php and mysql running.
set -eu
umask 077

if [ "$#" -ne 3 ] || { [ "$1" != backup ] && [ "$1" != restore ]; }; then
    echo "Usage: sh docker/snapshot.sh backup|restore ENV_FILE DIRECTORY" >&2
    exit 2
fi
env_file=$2
dir=$3
dc() {
    docker compose --env-file "$env_file" -f compose.production.yaml --profile scheduler "$@"
}

running=$(dc ps --status running --services)
if printf '%s\n' "$running" | grep -Eq '^(nginx|scheduler)$'; then
    echo "Stop nginx and scheduler and drain outstanding writes first." >&2
    exit 1
fi
for service in mysql php; do
    printf '%s\n' "$running" | grep -qx "$service" || { echo "$service must be running" >&2; exit 1; }
done

uploads=/app/house-backend/storage/app/public
db() {
    dc exec -T mysql sh -ec 'export MYSQL_PWD="$MYSQL_PASSWORD"; exec mysql -u "$MYSQL_USER" "$MYSQL_DATABASE" "$@"' sh "$@"
}
if [ "$1" = backup ]; then
    mkdir -- "$dir"
    dc exec -T mysql sh -ec 'export MYSQL_PWD="$MYSQL_PASSWORD"; exec mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF --skip-lock-tables -u "$MYSQL_USER" "$MYSQL_DATABASE"' > "$dir/database.sql"
    dc exec -T php tar -C "$uploads" -cf - . > "$dir/uploads.tar"
    (cd "$dir" && test -s database.sql && tar -tf uploads.tar >/dev/null && sha256sum database.sql uploads.tar > SHA256SUMS)
else
    # Restore only a trusted snapshot to a fresh project, before migrations.
    (cd "$dir" && sha256sum database.sql uploads.tar | cmp - SHA256SUMS && tar -tf uploads.tar >/dev/null)
    tables=$(db -Nse 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')
    files=$(dc exec -T php find "$uploads" -mindepth 1 -print -quit)
    if [ "$tables" != 0 ] || [ -n "$files" ]; then
        echo "Restore requires an empty database and upload volume." >&2
        exit 1
    fi
    db < "$dir/database.sql"
    dc exec -T php tar -C "$uploads" --no-same-owner -xf - < "$dir/uploads.tar"
fi
