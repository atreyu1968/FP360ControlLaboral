#!/usr/bin/env bash
set -Eeuo pipefail
source "$(dirname "$(readlink -f "$0")")/common.sh"
require_root; load_config; lock_deploy
was_active=0
if systemctl is-active --quiet apache2; then was_active=1; systemctl stop apache2; fi
trap 'if [[ $was_active == 1 ]]; then systemctl start apache2; fi' EXIT
backup_stopped
