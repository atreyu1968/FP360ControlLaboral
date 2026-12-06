#!/usr/bin/env bash
# Called by installer/updater as root after migration.
set -Eeuo pipefail
[[ $EUID -eq 0 ]] || exit 1
cat > /etc/systemd/system/fp360-resend.service <<'UNIT'
[Unit]
Description=FP360 Resend notification queue
After=network-online.target mariadb.service
Wants=network-online.target
ConditionPathExists=/etc/fp360-control-laboral/env
[Service]
Type=oneshot
EnvironmentFile=/etc/fp360-control-laboral/env
ExecStart=/usr/bin/flock -n -E 0 /run/lock/fp360-control-laboral.lock /usr/bin/php8.3 /opt/fp360-control-laboral/scripts/send-notifications.php
TimeoutStartSec=400
NoNewPrivileges=true
PrivateTmp=true
ProtectSystem=strict
ProtectHome=true
ReadWritePaths=/run/lock
UMask=0077
UNIT
cat > /etc/systemd/system/fp360-resend.timer <<'UNIT'
[Unit]
Description=Process FP360 notifications periodically
[Timer]
OnBootSec=2min
OnUnitInactiveSec=1min
Unit=fp360-resend.service
[Install]
WantedBy=timers.target
UNIT
systemctl daemon-reload
systemctl enable --now fp360-resend.timer
