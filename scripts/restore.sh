#!/usr/bin/env bash
set -Eeuo pipefail
source "$(dirname "$(readlink -f "$0")")/common.sh"
require_root; load_config; lock_deploy
[[ $# == 1 && -t 0 ]] || { echo "Uso: bash restore.sh /var/backups/fp360-control-laboral/<copia>"; exit 1; }
src=$(realpath -e "$1")
[[ "$(dirname "$src")" == "$BACKUPS" && -d "$src" ]] || { echo "Solo copias locales generadas por FP360."; exit 1; }
(cd "$src"; sha256sum --strict -c SHA256SUMS)
revision=$(cat "$src/revision")
[[ "$revision" =~ ^[0-9a-f]{40}$ ]]
git -C "$APP" cat-file -e "$revision^{commit}"
git -C "$APP" merge-base --is-ancestor "$revision" HEAD
[[ -z $(git -C "$APP" status --porcelain) ]] || { echo "Cambios locales; operación cancelada."; exit 1; }
echo "Se sustituirán todos los datos y documentos por la copia seleccionada."
read -rp 'Escriba RESTAURAR para continuar: ' confirm
[[ "$confirm" == RESTAURAR ]] || exit 1
systemctl stop apache2
trap 'echo "Restauración fallida; Apache permanece detenido. Conserve las copias y revise el error." >&2; systemctl stop apache2 || true' ERR
backup_stopped
stage=$(mktemp -d "$DATA/.restore.XXXXXXXX")
tar -xzf "$src/documents.tar.gz" -C "$stage" --no-same-owner
[[ -d "$stage/documents" && ! -L "$stage/documents" ]]
if find "$stage/documents" -mindepth 1 ! -type f -print -quit | grep -q .; then echo "Archivo inesperado"; exit 1; fi
git -C "$APP" reset --hard "$revision"
code_permissions
check_code
mariadb -e "DROP DATABASE fp360_laboral; CREATE DATABASE fp360_laboral CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb fp360_laboral < "$src/database.sql"
mv "$DATA/documents" "$stage/previous"
mv "$stage/documents" "$DATA/documents"
chown -R www-data:www-data "$DATA/documents"
chmod 700 "$DATA/documents"
find "$DATA/documents" -type f -exec chmod 600 {} +
migrate
# Restored pending messages may already have been delivered after the backup.
if [[ $(mariadb -N fp360_laboral -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='fp360_laboral' AND table_name='resend_settings'") == 1 ]]; then
  mariadb fp360_laboral -e "UPDATE resend_settings SET enabled=0 WHERE id=1"
  echo "Resend desactivado tras restaurar. Revise la cola antes de habilitar envíos."
fi
apache2ctl configtest
systemctl start apache2
curl -fsS http://127.0.0.1/ | grep -F 'Acceso a la plataforma' >/dev/null
echo "Restauración completada. Copia adicional previa conservada. Documentos anteriores: $stage/previous"
