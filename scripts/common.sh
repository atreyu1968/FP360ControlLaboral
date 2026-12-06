#!/usr/bin/env bash
# Common helpers for a dedicated Ubuntu container.
set -Eeuo pipefail
umask 077
APP=/opt/fp360-control-laboral
CONF=/etc/fp360-control-laboral
DATA=/var/lib/fp360-control-laboral
BACKUPS=/var/backups/fp360-control-laboral
REPO=https://github.com/atreyu1968/FP360ControlLaboral.git
require_root(){ [[ $EUID -eq 0 ]] || { echo "Ejecute como root." >&2; exit 1; }; }
load_config(){ [[ -f "$CONF/env" ]] || { echo "Instalación no configurada." >&2; exit 1; }; set -a; source "$CONF/env"; set +a; }
lock_deploy(){ mkdir -p /run/lock; exec 9>/run/lock/fp360-control-laboral.lock; flock -n 9 || { echo "Otra operación en curso." >&2; exit 1; }; }
migrate(){
  mariadb fp360_laboral <<'SQL'
CREATE TABLE IF NOT EXISTS schema_migrations (
 filename VARCHAR(180) PRIMARY KEY,
 sha256 CHAR(64) NOT NULL,
 applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL
  local f name sum old
  for f in "$APP"/database/migrations/*.sql; do
    name=$(basename "$f"); [[ "$name" =~ ^[0-9]{3}_[a-z0-9_]+\.sql$ ]] || return 1
    sum=$(sha256sum "$f" | cut -d' ' -f1)
    old=$(mariadb -N fp360_laboral -e "SELECT sha256 FROM schema_migrations WHERE filename='$name'")
    if [[ -n "$old" ]]; then
      [[ "$old" == "$sum" ]] || { echo "Migración histórica modificada: $name" >&2; return 1; }
      continue
    fi
    echo "Aplicando $name"
    mariadb fp360_laboral < "$f"
    mariadb fp360_laboral -e "INSERT INTO schema_migrations(filename,sha256) VALUES('$name','$sum')"
  done
}
code_permissions(){
  chown -R root:root "$APP"
  find "$APP" -path "$APP/.git" -prune -o -type d -exec chmod 755 {} +
  find "$APP" -path "$APP/.git" -prune -o -type f -exec chmod 644 {} +
  chmod 700 "$APP/.git"
}
check_code(){
  find "$APP/src" "$APP/public" "$APP/scripts" "$APP/tests" -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
  for t in "$APP"/tests/*_test.php; do php "$t"; done
}
backup_stopped(){
  local tmp dest
  mkdir -p "$BACKUPS"; chmod 700 "$BACKUPS"
  tmp=$(mktemp -d "$BACKUPS/.tmp.XXXXXXXX")
  dest="$BACKUPS/$(date -u +%Y%m%dT%H%M%SZ)-$(openssl rand -hex 4)"
  mariadb-dump --hex-blob --single-transaction --routines --triggers fp360_laboral > "$tmp/database.sql"
  tar -C "$DATA" -czf "$tmp/documents.tar.gz" documents
  git -C "$APP" rev-parse HEAD > "$tmp/revision"
  (cd "$tmp"; sha256sum database.sql documents.tar.gz revision > SHA256SUMS)
  mv "$tmp" "$dest"
  echo "Copia guardada: $dest"
}
