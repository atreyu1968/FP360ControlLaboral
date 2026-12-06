#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
[[ $EUID -eq 0 ]] || { echo "Ejecute como root."; exit 1; }
[[ -r /etc/os-release ]] || exit 1
source /etc/os-release
[[ "$ID" == ubuntu && "$VERSION_ID" == 24.04 ]] || { echo "Se requiere Ubuntu 24.04 LTS dedicado."; exit 1; }
[[ -t 0 ]] || { echo "Ejecute en una terminal interactiva."; exit 1; }
APP=/opt/fp360-control-laboral
CONF=/etc/fp360-control-laboral
DATA=/var/lib/fp360-control-laboral
[[ ! -e "$APP" && ! -e "$CONF" && ! -e "$DATA" ]] || { echo "Instalación previa o incompleta. No se sobrescribe."; exit 1; }
if command -v apache2 >/dev/null || command -v mariadbd >/dev/null || command -v nginx >/dev/null; then
  echo "Se requiere un contenedor dedicado sin servidor web ni MariaDB previos."; exit 1
fi
read -rp 'Dominio público (sin https://): ' domain
[[ "$domain" =~ ^[A-Za-z0-9][A-Za-z0-9.-]*\.[A-Za-z]{2,63}$ ]] || { echo "Dominio inválido."; exit 1; }
read -rp 'Correo del administrador: ' email
read -rp 'Nombre del administrador: ' name
read -rsp 'Contraseña inicial (12–72 bytes): ' password; echo
read -rsp 'Repita la contraseña: ' confirm; echo
[[ "$password" == "$confirm" && ${#password} -ge 12 && ${#password} -le 72 ]] || { echo "Contraseña inválida."; exit 1; }
unset confirm
trap 'echo "Instalación interrumpida. Revise el error; no se ha habilitado deliberadamente el sitio hasta completar los pasos." >&2; systemctl stop apache2 2>/dev/null || true' ERR
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends git curl ca-certificates apache2 mariadb-server mariadb-client php8.3 libapache2-mod-php8.3 php8.3-cli php8.3-mysql php8.3-mbstring php8.3-zip php8.3-xml php8.3-gd php8.3-curl qrencode openssl
systemctl stop apache2
systemctl enable --now mariadb
git clone --branch main --single-branch https://github.com/atreyu1968/FP360ControlLaboral.git "$APP"
chmod 755 "$APP"
source "$APP/scripts/common.sh"
lock_deploy
code_permissions
check_code
install -d -m 700 "$CONF"
install -d -m 755 "$DATA"
install -d -o www-data -g www-data -m 700 "$DATA/documents"
dbpass=$(openssl rand -hex 32); qrsecret=$(openssl rand -hex 32)
mariadb <<SQL
CREATE DATABASE fp360_laboral CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'fp360_app'@'localhost' IDENTIFIED BY '$dbpass';
GRANT SELECT, INSERT, UPDATE, DELETE ON fp360_laboral.* TO 'fp360_app'@'localhost';
SQL
cat > "$CONF/env" <<EOF
FP360_DSN='mysql:host=localhost;dbname=fp360_laboral;charset=utf8mb4'
FP360_DB_USER='fp360_app'
FP360_DB_PASSWORD='$dbpass'
FP360_DOCUMENT_ROOT='$DATA/documents'
FP360_PUBLIC_ORIGIN='https://$domain'
FP360_TERMINAL_SECRET='$qrsecret'
EOF
chmod 600 "$CONF/env"
load_config
migrate
printf '%s\n' "$password" | php "$APP/scripts/create-admin.php" "$email" "$name"
unset password
# Separate environment config readable only by the root Apache master process.
cat > /etc/apache2/conf-available/fp360-secrets.conf <<EOF
SetEnv FP360_DSN "${FP360_DSN}"
SetEnv FP360_DB_USER "${FP360_DB_USER}"
SetEnv FP360_DB_PASSWORD "${FP360_DB_PASSWORD}"
SetEnv FP360_DOCUMENT_ROOT "${FP360_DOCUMENT_ROOT}"
SetEnv FP360_PUBLIC_ORIGIN "${FP360_PUBLIC_ORIGIN}"
SetEnv FP360_TERMINAL_SECRET "${FP360_TERMINAL_SECRET}"
EOF
chmod 600 /etc/apache2/conf-available/fp360-secrets.conf
cat > /etc/apache2/sites-available/fp360.conf <<EOF
<VirtualHost *:80>
    ServerName $domain
    DocumentRoot $APP/public
    <Directory $APP/public>
        Options -Indexes -ExecCGI
        AllowOverride None
        Require all granted
    </Directory>
    SetEnvIf Authorization "(.+)" HTTP_AUTHORIZATION=\$1
    php_admin_value upload_max_filesize 10M
    php_admin_value post_max_size 12M
    php_admin_flag display_errors Off
    php_admin_flag log_errors On
    ErrorLog \${APACHE_LOG_DIR}/fp360-error.log
    LogFormat "%a %t %m %U %>s %b" fp360_safe
    CustomLog \${APACHE_LOG_DIR}/fp360-access.log fp360_safe
</VirtualHost>
EOF
a2dissite 000-default
a2enconf fp360-secrets
a2ensite fp360
apache2ctl configtest
systemctl enable --now apache2
curl -fsS -H "Host: $domain" http://127.0.0.1/ | grep -F 'Acceso a la plataforma' >/dev/null
bash "$APP/scripts/resend-timer.sh"
echo "Instalación inicial completada: https://$domain"
echo "Configure el túnel HTTPS existente hacia la IP del contenedor:80; restrinja el acceso directo al puerto 80."
echo "Prototipo de desarrollo: no introduzca datos laborales reales."
