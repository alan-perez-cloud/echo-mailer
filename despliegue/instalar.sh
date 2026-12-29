#!/usr/bin/env bash
# Instala la API en un servidor Ubuntu 24.04 nuevo. Se puede repetir: no borra datos.
#   sudo bash instalar.sh IP-DEL-SERVIDOR https://mi-panel.netlify.app [rama]
set -euo pipefail

IP=${1:?Falta la IP del servidor}
PANEL=${2:?Falta la dirección del panel en Netlify}
RAMA=${3:-main}
PANEL=${PANEL%/}
SITIO=/var/www/echo-mailer
ENV=$SITIO/api/bandeja/.env
[ "$EUID" -eq 0 ] || { echo "Hay que usar sudo"; exit 1; }

echo "== Memoria de respaldo, para que Chrome tenga espacio"
if ! swapon --show | grep -q .; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q /swapfile /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo "== Programas"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -y -q apache2 libapache2-mod-php php-mysql php-imap php-curl php-mbstring php-xml php-gd \
  mariadb-server composer git unzip snapd fonts-liberation
if ! command -v google-chrome >/dev/null; then
  curl -fsSLo /tmp/chrome.deb https://dl.google.com/linux/direct/google-chrome-stable_current_amd64.deb
  apt-get install -y -q /tmp/chrome.deb
fi
command -v certbot >/dev/null || { snap install --classic certbot; ln -sf /snap/bin/certbot /usr/bin/certbot; }
timedatectl set-timezone America/Lima

echo "== Código"
if [ -d $SITIO/.git ]; then
  git -C $SITIO fetch -q && git -C $SITIO checkout -q "$RAMA" && git -C $SITIO pull -q
else
  git clone -q -b "$RAMA" https://github.com/alan-perez-cloud/echo-mailer.git $SITIO
fi
COMPOSER_ALLOW_SUPERUSER=1 composer install -q --no-dev --working-dir=$SITIO/api

echo "== Base de datos"
if [ ! -f $ENV ]; then
  CLAVE=$(openssl rand -hex 24)
  mariadb -e "CREATE DATABASE IF NOT EXISTS promotion_system CHARACTER SET utf8mb4;
    CREATE OR REPLACE USER 'echo'@'localhost' IDENTIFIED BY '$CLAVE';
    GRANT ALL ON promotion_system.* TO 'echo'@'localhost';"
  cat > $ENV <<FIN
TOKENS_GROQ_1=
TOKENS_GROQ_2=
TOKENS_GROQ_FICHAS=
# 1 = envía solo a test_email. 0 = envía a los medios reales.
MODO_PRUEBA=1
URL_PANEL=$PANEL
URL_PUBLICA=$PANEL/api
DB_HOST=localhost
DB_USER=echo
DB_PASS=$CLAVE
DB_NAME=promotion_system
FIN
fi
if [ -z "$(mariadb -N -e "SHOW TABLES FROM promotion_system")" ]; then
  mariadb --default-character-set=utf8mb4 promotion_system < $SITIO/sql/promotion_system.sql
fi

# PHP solo escribe donde se guardan archivos; el resto del código es de root
chown -R root:root $SITIO
chown -R www-data:www-data $SITIO/api/adjuntos $SITIO/api/archivos/subidos $SITIO/api/fichas/fotos $SITIO/api/fichas/pdf $ENV
chmod 600 $ENV

echo "== Apache"
a2enmod -q ssl headers setenvif alias
cat > /etc/apache2/conf-available/echo-mailer.conf <<FIN
Alias /api $SITIO/api
<Directory $SITIO/api>
    AllowOverride All
    Require all granted
</Directory>
ServerTokens Prod
ServerSignature Off
FIN
a2enconf -q echo-mailer
systemctl reload apache2

echo "== Certificado de la IP (dura 6 días y se renueva solo)"
if [ ! -f "/etc/letsencrypt/live/$IP/fullchain.pem" ]; then
  certbot certonly --non-interactive --agree-tos --register-unsafely-without-email \
    --preferred-profile shortlived --webroot --webroot-path /var/www/html --ip-address "$IP" \
    --deploy-hook "systemctl reload apache2"
fi
cat > /etc/apache2/sites-available/echo-ssl.conf <<FIN
<VirtualHost *:443>
    DocumentRoot /var/www/html
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/$IP/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/$IP/privkey.pem
</VirtualHost>
FIN
# por http solo pasa la renovación del certificado; la API exige https
cat > /etc/apache2/sites-available/000-default.conf <<'FIN'
<VirtualHost *:80>
    DocumentRoot /var/www/html
    <Location /api>
        Require all denied
    </Location>
</VirtualHost>
FIN
a2ensite -q echo-ssl
apache2ctl configtest && systemctl reload apache2

echo "== Tareas automáticas y copia diaria"
install -m 644 $SITIO/despliegue/tareas.cron /etc/cron.d/echo-mailer
install -d -m 700 /var/backups/echo-mailer

echo
echo "Listo. Faltan dos pasos a mano:"
echo "  1. Los tokens de Groq:      sudo nano $ENV"
echo "  2. Tu usuario del panel:    sudo -u www-data php $SITIO/api/auth/crear_usuario.php"
