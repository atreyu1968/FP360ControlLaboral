#!/usr/bin/env bash
set -Eeuo pipefail
source "$(dirname "$(readlink -f "$0")")/common.sh"
require_root; load_config; lock_deploy
[[ -z $(git -C "$APP" status --porcelain) ]] || { echo "Hay cambios locales; actualización cancelada."; exit 1; }
git -C "$APP" fetch origin main
old=$(git -C "$APP" rev-parse HEAD)
new=$(git -C "$APP" rev-parse origin/main)
[[ "$old" != "$new" ]] || { echo "Ya está actualizado."; exit 0; }
git -C "$APP" merge-base --is-ancestor "$old" "$new" || { echo "Historial divergente; actualización cancelada."; exit 1; }
if ! php8.3 -m | grep -Fx gd >/dev/null || ! php8.3 -m | grep -Fx curl >/dev/null; then
  apt-get update
  apt-get install -y --no-install-recommends php8.3-gd php8.3-curl
fi
systemctl stop apache2
trap 'echo "Actualización fallida. Apache permanece detenido. Revise la copia y el procedimiento de recuperación." >&2; systemctl stop apache2 || true' ERR
backup_stopped
git -C "$APP" merge --ff-only "$new"
code_permissions
check_code
migrate
apache2ctl configtest
systemctl start apache2
curl -fsS http://127.0.0.1/ | grep -F 'Acceso a la plataforma' >/dev/null
bash "$APP/scripts/resend-timer.sh"
echo "Actualizado: $new"
