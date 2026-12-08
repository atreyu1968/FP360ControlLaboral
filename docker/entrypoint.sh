#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd /opt/fp360
fail(){ echo "FP360: $*" >&2; exit 1; }
[[ "${FP360_DB_ROOT_PASSWORD:-}" =~ ^[A-Za-z0-9]{32,128}$ ]] || fail "La contraseña root de MariaDB debe tener 32–128 caracteres alfanuméricos."
[[ "${FP360_DB_PASSWORD:-}" =~ ^[A-Za-z0-9]{32,128}$ ]] || fail "La contraseña de aplicación debe tener 32–128 caracteres alfanuméricos."
[[ "${FP360_TERMINAL_SECRET:-}" =~ ^[A-Za-z0-9]{32,128}$ ]] || fail "Configure un secreto persistente de 32–128 caracteres alfanuméricos."
[[ "$FP360_DB_PASSWORD" != "$FP360_DB_ROOT_PASSWORD" && "$FP360_TERMINAL_SECRET" != "$FP360_DB_ROOT_PASSWORD" && "$FP360_TERMINAL_SECRET" != "$FP360_DB_PASSWORD" ]] || fail "Utilice tres secretos diferentes."
php -r 'require "src/terminal.php"; terminal_origin(); terminal_secret();' || fail "Configure FP360_PUBLIC_ORIGIN con un origen HTTPS."
install -d -m 755 /var/lib/fp360
install -d -o www-data -g www-data -m 700 /var/lib/fp360/documents
install -d -m 700 /var/backups/fp360
# Hold this lock throughout the lifetime of the app, not just migration.
# A concurrent container sharing this local volume must wait for the old one to stop.
exec 9>/var/lib/fp360/.deploy.lock
flock -w 60 9 || fail "Hay otra instancia activa. Detenga la anterior y vuelva a desplegar."
[[ ! -e /var/lib/fp360/.migration-in-progress ]] || fail "Migración anterior incompleta. Restaure una copia y revise el marcador antes de reintentar."
client=$(mktemp /tmp/fp360-db.XXXXXXXX)
trap 'rm -f "$client"' EXIT
printf '[client]\nhost=db\nuser=root\npassword=%s\nprotocol=tcp\n' "$FP360_DB_ROOT_PASSWORD" > "$client"
sql(){ mariadb --defaults-extra-file="$client" --batch --skip-column-names fp360_laboral "$@"; }
for i in {1..60}; do if sql -e 'SELECT 1' >/dev/null 2>&1; then break; fi; sleep 2; done
sql -e 'SELECT 1' >/dev/null || fail "No se puede conectar a MariaDB. No cambie su contraseña sobre un volumen existente."
# Verify that a nonempty imported database has migration history.
tables=$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='fp360_laboral'")
history=$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='fp360_laboral' AND table_name='schema_migrations'")
if [[ "$tables" != 0 && "$history" != 1 ]]; then fail "Base existente sin historial de migraciones: se requiere importación supervisada."; fi
sql -e 'CREATE TABLE IF NOT EXISTS schema_migrations (filename VARCHAR(180) PRIMARY KEY, sha256 CHAR(64) NOT NULL, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)'
declare -A known=()
pending=()
for f in database/migrations/*.sql; do
  name=$(basename "$f")
  [[ "$name" =~ ^[0-9]{3}_[a-z0-9_]+\.sql$ ]] || fail "Nombre de migración inválido."
  sum=$(sha256sum "$f" | cut -d' ' -f1);known["$name"]="$sum"
  old=$(sql -e "SELECT sha256 FROM schema_migrations WHERE filename='$name'")
  if [[ -z "$old" ]]; then pending+=("$f"); elif [[ "$old" != "$sum" ]]; then fail "Migración histórica modificada: $name"; fi
done
# Read SQL results into a file rather than hiding errors in process substitution.
applied=$(sql -e 'SELECT filename FROM schema_migrations')
while IFS= read -r name; do
  [[ -z "$name" || -v 'known[$name]' ]] || fail "La base contiene una migración desconocida. No se admite retroceso automático."
done <<< "$applied"
backup(){
  local tmp dest
  tmp=$(mktemp -d /var/backups/fp360/.tmp.XXXXXXXX)
  dest="/var/backups/fp360/$(date -u +%Y%m%dT%H%M%SZ)-$(openssl rand -hex 4)"
  mariadb-dump --defaults-extra-file="$client" --hex-blob --single-transaction --routines --triggers fp360_laboral > "$tmp/database.sql"
  tar -C /var/lib/fp360 -czf "$tmp/documents.tar.gz" documents
  sql -e 'SELECT filename,sha256 FROM schema_migrations ORDER BY filename' > "$tmp/migrations.tsv"
  (cd "$tmp"; sha256sum database.sql documents.tar.gz migrations.tsv > SHA256SUMS)
  mv "$tmp" "$dest"
  echo "Copia previa: $dest"
}
# Existing installations: snapshot before the new version starts accepting writes.
if [[ "$tables" != 0 ]]; then backup; fi
if (( ${#pending[@]} )); then
  printf '%s\n' "${pending[@]}" > /var/lib/fp360/.migration-in-progress
  for f in "${pending[@]}"; do
    name=$(basename "$f");sum="${known[$name]}"
    echo "Aplicando $name"
    sql < "$f"
    sql -e "INSERT INTO schema_migrations(filename,sha256) VALUES('$name','$sum')"
  done
  rm /var/lib/fp360/.migration-in-progress
fi
# Runtime account has no DDL privileges. MariaDB is on the isolated stack network.
sql -e "CREATE USER IF NOT EXISTS 'fp360_app'@'%' IDENTIFIED BY '$FP360_DB_PASSWORD'; GRANT SELECT, INSERT, UPDATE, DELETE ON fp360_laboral.* TO 'fp360_app'@'%'"
php -r 'require "src/bootstrap.php"; db()->query("SELECT 1");' || fail "La contraseña de aplicación no coincide con la base existente."
admins=$(sql -e 'SELECT COUNT(*) FROM users WHERE platform_admin=1 AND active=1')
if [[ "$admins" == 0 ]]; then
  users=$(sql -e 'SELECT COUNT(*) FROM users')
  [[ "$users" == 0 ]] || fail "Base con usuarios pero sin superadministrador activo. Requiere recuperación supervisada."
  [[ -n "${FP360_ADMIN_EMAIL:-}" && -n "${FP360_ADMIN_NAME:-}" && -n "${FP360_ADMIN_PASSWORD:-}" ]] || fail "Configure las tres variables FP360_ADMIN_* para el primer inicio."
  [[ "$FP360_ADMIN_PASSWORD" != *$'\n'* && "$FP360_ADMIN_PASSWORD" != *$'\r'* ]] || fail "Contraseña inicial no válida."
  printf '%s\n' "$FP360_ADMIN_PASSWORD" | php scripts/create-admin.php "$FP360_ADMIN_EMAIL" "$FP360_ADMIN_NAME"
fi
rm -f "$client";trap - EXIT
unset FP360_DB_ROOT_PASSWORD FP360_ADMIN_PASSWORD FP360_ADMIN_EMAIL FP360_ADMIN_NAME
# Both subprocesses inherit only runtime credentials. Mail runs as www-data.
apache2ctl configtest
umask 022
setsid bash -c 'while :; do runuser -u www-data -- php /opt/fp360/scripts/send-notifications.php || true; sleep 60; done' &
mailpid=$!
apache2-foreground &
webpid=$!
shutdown(){
  trap - TERM INT EXIT
  kill -TERM -- "-$mailpid" 2>/dev/null || true
  kill -WINCH "$webpid" 2>/dev/null || true
  wait "$webpid" 2>/dev/null || true
  wait "$mailpid" 2>/dev/null || true
}
trap 'shutdown; exit 0' TERM INT
trap shutdown EXIT
wait -n "$webpid" "$mailpid"
