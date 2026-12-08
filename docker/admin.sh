#!/usr/bin/env bash
set -euo pipefail
read -rp 'Correo del administrador: ' email
read -rp 'Nombre del administrador: ' name
read -rsp 'Contraseña (12 a 72 bytes): ' pass; echo
read -rsp 'Repita la contraseña: ' confirm; echo
[[ "$pass" == "$confirm" ]] || { echo 'Las contraseñas no coinciden.'; exit 1; }
printf '%s\n' "$pass" | php /opt/fp360/docker/create-first-admin.php "$email" "$name"
unset pass confirm
