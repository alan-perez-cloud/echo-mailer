#!/usr/bin/env bash
# Instala la API de Echo Mailer en el servidor de PrintCraft (Amazon Linux 2023 con Caddy), aparte de él.
# Se puede repetir: no borra datos.
#   sudo IMAP_SO=/ruta/imap.so bash instalar.sh DOMINIO-DE-LA-API https://mi-panel.netlify.app [rama]
set -euo pipefail

DOMINIO=${1:?Falta el dominio de la API}
PANEL=${2:?Falta la dirección del panel en Netlify}
RAMA=${3:-main}
PANEL=${PANEL%/}
REPO=${REPO:-https://github.com/alan-perez-cloud/echo-mailer.git}
SITIO=/opt/echo-mailer
ENV=$SITIO/api/bandeja/.env
PHP=8.5
[ "$EUID" -eq 0 ] || { echo "Hay que usar sudo"; exit 1; }
[[ $DOMINIO =~ ^[a-z0-9.-]+$ && $PANEL =~ ^https://[a-z0-9.-]+$ ]] || { echo "Revisa el dominio y la dirección del panel"; exit 1; }

# PrintCraft se comprueba antes de empezar y después de cada paso que podría afectarlo
printcraft() {
  local vivo
  vivo=$(systemctl show printcraft-api caddy postgresql redis6 -p MainPID --value | tr -s '\n' ' ')
  for _ in 1 2 3 4 5; do
    curl -sf -m 5 -o /dev/null http://localhost:8080/api/v1/alphabets && { echo "$vivo"; return 0; }
    sleep 2
  done
  return 1
}
ANTES=$(printcraft) || { echo "PrintCraft no responde: no instalo nada"; exit 1; }
sigue_bien() { [ "$(printcraft)" = "$ANTES" ] || { echo "PrintCraft cambió después de: $1. Me detengo"; exit 1; }; }

libre=$(df --output=avail -m / | tail -1)
[ -d $SITIO ] || [ "$libre" -gt 2500 ] || { echo "Quedan $libre MB en el disco y hacen falta 2500"; exit 1; }

echo "== Memoria de respaldo"
if ! swapon --show | grep -q .; then
  dd if=/dev/zero of=/swapfile bs=1M count=1024 status=none
  chmod 600 /swapfile
  mkswap /swapfile >/dev/null
  swapon /swapfile
  grep -q /swapfile /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo "== Límites: PrintCraft va primero"
cat > /etc/systemd/system/echo.slice <<'FIN'
[Unit]
Description=Todo lo de Echo Mailer, con tope de memoria y prioridad baja

[Slice]
MemoryHigh=300M
MemoryMax=380M
MemorySwapMax=700M
CPUWeight=20
IOWeight=20
TasksMax=120
FIN
mkdir -p /etc/systemd/system/mariadb.service.d
printf '[Service]\nSlice=echo.slice\n' > /etc/systemd/system/mariadb.service.d/echo.conf
systemctl daemon-reload

echo "== Programas"
dnf install -y -q php$PHP-fpm php$PHP-cli php$PHP-mysqlnd php$PHP-mbstring php$PHP-xml mariadb1011-server git unzip
systemctl disable -q --now php-fpm 2>/dev/null || true
EXTENSIONES=$(php -r 'echo ini_get("extension_dir");')
if [ -n "${IMAP_SO:-}" ]; then
  install -m 755 "$IMAP_SO" "$EXTENSIONES/imap.so"
  echo 'extension=imap' > /etc/php.d/40-imap.ini
fi
php -r 'exit(function_exists("imap_open") ? 0 : 1);' || { echo "Falta la extensión que lee el correo: usa IMAP_SO"; exit 1; }
sigue_bien "instalar los programas"

echo "== Usuario y código"
id echo-mailer &>/dev/null || useradd --system --home-dir $SITIO --no-create-home --shell /sbin/nologin echo-mailer
if [ -d $SITIO/.git ]; then
  git -C $SITIO fetch -q origin "$RAMA" && git -C $SITIO checkout -q -B "$RAMA" FETCH_HEAD
else
  git clone -q --depth 1 -b "$RAMA" "$REPO" $SITIO
fi
if ! command -v composer >/dev/null; then
  curl -fsSLo /tmp/composer https://getcomposer.org/download/latest-stable/composer.phar
  echo "$(curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar.sha256)  /tmp/composer" | sha256sum -c --quiet
  install -m 755 /tmp/composer /usr/local/bin/composer && rm /tmp/composer
fi
COMPOSER_ALLOW_SUPERUSER=1 /usr/local/bin/composer install -q --no-dev --working-dir=$SITIO/api

echo "== Base de datos"
# chica, y sin escuchar en la red
cat > /etc/my.cnf.d/echo-mailer.cnf <<'FIN'
[mariadbd]
skip-networking
innodb_buffer_pool_size=48M
innodb_log_file_size=16M
max_connections=20
performance_schema=OFF
table_open_cache=200
FIN
systemctl enable -q --now mariadb
if [ ! -f $ENV ]; then
  CLAVE=$(openssl rand -hex 24)
  mariadb -e "CREATE DATABASE IF NOT EXISTS promotion_system CHARACTER SET utf8mb4;
    CREATE OR REPLACE USER 'echo'@'localhost' IDENTIFIED BY '$CLAVE';
    GRANT ALL ON promotion_system.* TO 'echo'@'localhost';"
  ( umask 077; cat > $ENV <<FIN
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
  )
fi
if [ -z "$(mariadb -N -e "SHOW TABLES FROM promotion_system")" ]; then
  mariadb --default-character-set=utf8mb4 promotion_system < $SITIO/sql/promotion_system.sql
fi
# cambios de la base posteriores a la primera instalación; todos se pueden repetir
mariadb --default-character-set=utf8mb4 promotion_system < $SITIO/sql/programar-respuesta.sql

# PHP solo escribe donde se guardan archivos; el resto del código es de root
chown -R root:root $SITIO
chown -R echo-mailer:echo-mailer $SITIO/api/adjuntos $SITIO/api/archivos/subidos $SITIO/api/fichas/fotos $SITIO/api/fichas/pdf $ENV
chmod 600 $ENV
sigue_bien "la base de datos"

echo "== PHP"
mkdir -p /etc/echo-mailer
cat > /etc/echo-mailer/php-fpm.conf <<'FIN'
[global]
error_log = syslog
daemonize = no

[echo-mailer]
user = echo-mailer
group = echo-mailer
listen = /run/echo-mailer/php.sock
listen.owner = caddy
listen.group = caddy
listen.mode = 0600
; sin visitas no queda ningún proceso ocupando memoria
pm = ondemand
pm.max_children = 4
pm.process_idle_timeout = 20s
pm.max_requests = 200
request_terminate_timeout = 180s
php_admin_value[memory_limit] = 96M
php_admin_value[post_max_size] = 24M
php_admin_value[upload_max_filesize] = 20M
php_admin_value[expose_php] = Off
php_admin_value[display_errors] = Off
php_admin_value[log_errors] = On
FIN
cat > /etc/systemd/system/echo-php.service <<'FIN'
[Unit]
Description=API de Echo Mailer
After=mariadb.service
Wants=mariadb.service

[Service]
Type=notify
ExecStart=/usr/sbin/php-fpm --nodaemonize --fpm-config /etc/echo-mailer/php-fpm.conf
ExecReload=/bin/kill -USR2 $MAINPID
Slice=echo.slice
RuntimeDirectory=echo-mailer
PrivateTmp=yes
Nice=10
Restart=on-failure

[Install]
WantedBy=multi-user.target
FIN
systemctl daemon-reload
systemctl enable -q echo-php
systemctl restart echo-php

echo "== Tareas automáticas y copia diaria"
tarea() { # nombre, descripción, cuándo, orden, usuario
  cat > /etc/systemd/system/echo-$1.service <<FIN
[Unit]
Description=Echo Mailer: $2
After=mariadb.service

[Service]
Type=oneshot
User=$5
ExecStart=$4
Slice=echo.slice
Nice=15
IOSchedulingClass=idle
TimeoutStartSec=50min
FIN
  cat > /etc/systemd/system/echo-$1.timer <<FIN
[Unit]
Description=Echo Mailer: $2

[Timer]
OnCalendar=$3
AccuracySec=1s

[Install]
WantedBy=timers.target
FIN
}
# mira cada minuto si ya toca; el ritmo lo pone api/config/ritmo.php
tarea envio "envía un lote" "*:*:10" "/usr/bin/php -d memory_limit=96M $SITIO/api/cron/iniciar_mailing-cron.php" echo-mailer
tarea lectura "lee las respuestas" "*:00:30" "/usr/bin/php -d memory_limit=96M $SITIO/api/cron/extraer_imap-cron.php" echo-mailer
# las respuestas con día y hora se miran cada minuto
tarea programadas "envía las respuestas programadas" "*:*:40" "/usr/bin/php -d memory_limit=96M $SITIO/api/cron/responder-cron.php programadas" echo-mailer
tarea respuestas "clasifica y contesta" "*:10:30" "/usr/bin/php -d memory_limit=96M $SITIO/api/cron/responder-cron.php" echo-mailer
tarea copia "copia de la base" "*-*-* 09:30:00 UTC" "/usr/local/bin/echo-copia" root
cat > /usr/local/bin/echo-copia <<'FIN'
#!/usr/bin/env bash
# copia de la base, se guardan las últimas 14
set -euo pipefail
cd /var/backups/echo-mailer
mariadb-dump --single-transaction promotion_system | gzip > "$(date +%F).sql.gz"
ls -1t ./*.sql.gz | tail -n +15 | xargs -r rm --
FIN
chmod 755 /usr/local/bin/echo-copia
install -d -m 700 /var/backups/echo-mailer
systemctl daemon-reload
systemctl enable -q echo-envio.timer echo-lectura.timer echo-respuestas.timer echo-programadas.timer echo-copia.timer
systemctl restart echo-envio.timer echo-lectura.timer echo-respuestas.timer echo-programadas.timer echo-copia.timer

echo "== Dirección web"
# solo se puede pedir lo que usa el panel y los archivos que van a los medios; lo demás no existe
cat > /etc/caddy/echo-mailer.caddy <<FIN
$DOMINIO {
	${TLS_PRUEBA:+tls internal}
	root * $SITIO
	header -Server
	header X-Content-Type-Options nosniff

	@archivos path_regexp ^/api/(archivos/subidos/[a-f0-9]{12}/[^/]+\.(wav|flac|mp3|mp4|mov|pdf)|fichas/fotos/[0-9]+-[a-f0-9]{16}\.jpg|fichas/pdf/[^/]+\.pdf)$
	handle @archivos {
		file_server
	}

	@panel path_regexp ^/api/((archivos|bandeja|campanas|enviador|fichas|registro)/[a-z0-9_-]+|auth/(login|usuario)|config/conex-campanas)\.php$
	handle @panel {
		request_body {
			max_size 24MB
		}
		reverse_proxy unix//run/echo-mailer/php.sock {
			transport fastcgi {
				split .php
				read_timeout 180s
			}
		}
	}

	handle {
		respond 404
	}
}
FIN
if ! grep -q '^import echo-mailer.caddy' /etc/caddy/Caddyfile; then
  cp -p /etc/caddy/Caddyfile /etc/caddy/Caddyfile.antes-de-echo
  printf '\nimport echo-mailer.caddy\n' >> /etc/caddy/Caddyfile
fi
deshacer() {
  sed -i '/^import echo-mailer.caddy/d' /etc/caddy/Caddyfile
  systemctl reload caddy || true
  echo "$1. Quité a Echo de Caddy y PrintCraft queda como estaba"
  exit 1
}
caddy=$(command -v caddy || echo /usr/local/bin/caddy)
$caddy validate --config /etc/caddy/Caddyfile >/tmp/caddy-echo.log 2>&1 || { tail -5 /tmp/caddy-echo.log; deshacer "La configuración no es válida"; }
# recargar no corta a nadie: las visitas que estén abiertas siguen
systemctl reload caddy || deshacer "Caddy no aceptó el cambio"
[ "$(printcraft)" = "$ANTES" ] || deshacer "PrintCraft dejó de responder igual"

echo
echo "Listo. PrintCraft sigue igual y Echo responde en https://$DOMINIO/api"
echo "Faltan dos pasos a mano:"
echo "  1. Los tokens de Groq:      sudo nano $ENV"
echo "  2. Tu usuario del panel:    sudo -u echo-mailer php $SITIO/api/auth/crear_usuario.php"
echo "Para apagar Echo sin tocar PrintCraft:  sudo bash $SITIO/despliegue/apagar.sh"
