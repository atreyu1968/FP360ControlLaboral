#!/usr/bin/env bash
set -u
trap 'exit 0' TERM INT
while true; do
    php /opt/fp360/scripts/send-notifications.php || echo "Error procesando cola; se reintentará en 60 segundos." >&2
    sleep 60 &
    wait $! || true
done
