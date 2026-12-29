#!/usr/bin/env bash
# Prueba el instalador dentro del contenedor que levanta .github/workflows/probar-instalador.yml
set -uo pipefail
RAMA=$1
H=echo.prueba.test
fallas=0
ver() { if [ "$2" = "$3" ]; then echo "  bien  $1"; else echo "  MAL   $1: salió '$2', se esperaba '$3'"; fallas=$((fallas + 1)); fi; }
[ -f /.dockerenv ] || { echo "Solo dentro del contenedor de prueba"; exit 1; }

# un PrintCraft de mentira, armado como el real
useradd --system caddy
mkdir -p /etc/caddy /srv/pc/api/v1 && echo '["qwerty"]' > /srv/pc/api/v1/alphabets
printf 'api.leprintcraft.test {\n\ttls internal\n\treverse_proxy localhost:8080\n}\n' > /etc/caddy/Caddyfile
servicio() { printf '[Service]\nExecStart=%s\n%s\n[Install]\nWantedBy=multi-user.target\n' "$2" "${3:-}" > /etc/systemd/system/$1.service; }
servicio printcraft-api "/usr/bin/python3 -m http.server 8080 -d /srv/pc"
servicio caddy "/usr/local/bin/caddy run --config /etc/caddy/Caddyfile" $'User=caddy\nAmbientCapabilities=CAP_NET_BIND_SERVICE\nEnvironment=HOME=/tmp/caddy\nExecReload=/usr/local/bin/caddy reload --config /etc/caddy/Caddyfile'
servicio postgresql "/usr/bin/sleep infinity"; servicio redis6 "/usr/bin/sleep infinity"
systemctl daemon-reload; systemctl start printcraft-api caddy postgresql redis6; sleep 4
pids() { systemctl show printcraft-api caddy postgresql redis6 -p MainPID --value | tr -s '\n' ' '; }
A=$(pids)

instalar() { TLS_PRUEBA=1 IMAP_SO=/obra/imap.so bash /obra/despliegue/instalar.sh $H https://panel.prueba.test "$RAMA"; }
instalar; ver "se instala" $? 0
C=(curl -sk --resolve $H:443:127.0.0.1 --resolve api.leprintcraft.test:443:127.0.0.1)
codigo() { "${C[@]}" -o /dev/null -w '%{http_code}' "$@"; }
B=https://$H/api

echo "== PrintCraft"
ver "mismos procesos" "$(pids)" "$A"
ver "responde" "$("${C[@]}" https://api.leprintcraft.test/api/v1/alphabets)" '["qwerty"]'

echo "== Lo que no se puede pedir"
touch /opt/echo-mailer/api/archivos/subidos/malo.php
for u in bandeja/.env config/conexion.php config/credenciales.php vendor/autoload.php cron/iniciar_mailing-cron.php auth/crear_usuario.php enviar-emails.php log.txt composer.json archivos/subidos/malo.php ../.git/config ../sql/login.sql fichas/pdf/ '' prom_system/index.html adjuntos/x.pdf; do
  ver "$u" "$(codigo --path-as-is $B/$u)" 404
done
rm /opt/echo-mailer/api/archivos/subidos/malo.php
for u in enviador/cuentas.php fichas/fichas.php?foto=1-0123456789abcdef.jpg registro/registro.php config/conex-campanas.php bandeja/tabla_bandeja.php; do ver "sin sesión $u" "$(codigo $B/$u)" 401; done

echo "== Uso normal"
printf 'alan\n\nclave larga 1\n' | sudo -u echo-mailer php /opt/echo-mailer/api/auth/crear_usuario.php; ver "crear usuario" $? 0
json() { "${C[@]}" -H 'Content-Type: application/json' -H "Authorization: Bearer ${L:-}" "$@"; }
L=$(json -d '{"usuario":"alan","clave":"clave larga 1"}' $B/auth/login.php | php -r 'echo json_decode(stream_get_contents(STDIN),true)["llave"] ?? "";')
ver "entrar" "$([ -n "$L" ] && echo sí)" sí
ver "categorías" "$(json $B/enviador/categorias.php)" '["Jazz","Pop","Rock","World Music","Classical","Prueba"]'
ver "panel de Netlify permitido" "$(json -H 'Origin: https://panel.prueba.test' -D - -o /dev/null $B/enviador/categorias.php | tr -d '\r' | grep -i '^access-control-allow-origin' | cut -d' ' -f2)" https://panel.prueba.test
ver "otro origen no" "$(json -H 'Origin: https://malo.test' -D - -o /dev/null $B/enviador/categorias.php | grep -ci '^access-control-allow-origin')" 0
mariadb promotion_system -e "INSERT INTO email_accounts (sender_name,email,password,smtp_host,smtp_port) VALUES ('P','p@prueba.test','x','localhost',465); INSERT INTO campañas (id,artista,enlace,music_genre,id_email_account,activa) VALUES (900,'Prueba','https://x.test','Prueba',LAST_INSERT_ID(),4);
  INSERT INTO fichas (id_campaña,idioma,original,datos) VALUES (900,'esp',1,'{\"nombre\":\"Marea Sur\"}'),(900,'fr',0,'{}')"
{ printf '%%PDF-1.7\n'; head -c 3000000 /dev/urandom; } > /tmp/f.pdf
pdf() { "${C[@]}" -H "Authorization: Bearer $L" -F accion=aprobar -F campana=900 -F idioma=fr -F copia=@/tmp/f.pdf -F original=@/tmp/f.pdf $B/fichas/fichas.php; }
ver "aprobar ficha" "$(pdf)" '{"ok":true}'
U=$(mariadb -N promotion_system -e "SELECT url FROM archivos WHERE campaña_id=900 AND idioma='fr'")
ver "el enlace lleva la dirección del panel" "${U%/fichas/*}" https://panel.prueba.test/api
ver "el PDF se baja entero" "$("${C[@]}" $B/${U#*/api/} | sha256sum)" "$(sha256sum < /tmp/f.pdf)"
ver "tipo del PDF" "$("${C[@]}" -o /dev/null -w '%{content_type}' $B/${U#*/api/})" application/pdf

echo "== Correo"
cat > /tmp/imap.php <<'P'
<?php foreach (['/imap/ssl' => 'imap.gmail.com', '/imap/ssl/' => 'imap.gmail.com'] as $m => $h) { @imap_open('{' . $h . ':993' . rtrim($m, '/') . '}INBOX', 'nadie@example.com', 'x', OP_READONLY, 1); echo implode(' ', imap_errors() ?: ['nada']), "\n"; break; }
P
php /tmp/imap.php | tee /tmp/imap.txt; ver "llega a Gmail y solo falla la contraseña" "$(grep -ciE 'invalid credentials|authentication|login' /tmp/imap.txt)" 1
for t in envio lectura respuestas copia; do systemctl start echo-$t.service; ver "tarea $t" "$(systemctl show echo-$t.service -p Result --value)" success; done
journalctl --no-pager -q -t php -t php-fpm -u echo-php -u echo-envio -u echo-lectura -u echo-respuestas | grep -iE 'warning|deprecated|fatal|error' | sort | uniq -c | head -20
mariadb -N promotion_system -e "SELECT tarea,resultado,LEFT(detalle,140) FROM logs ORDER BY id DESC LIMIT 6"
find /opt/echo-mailer/api -name '*.php' -not -path '*/prom_system/*' -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l 2>&1 | grep -v '^No syntax\|^$' | head
ver "copia de la base" "$(gzip -t /var/backups/echo-mailer/*.gz && echo sí)" sí
systemctl list-timers --no-pager | grep echo

echo "== Memoria de todo Echo"
for i in 1 2 3 4 5 6; do json $B/bandeja/tabla_bandeja.php >/dev/null & done; wait
echo "  con visitas: $(($(systemctl show echo.slice -p MemoryCurrent --value) / 1048576)) MB"; ps -eo comm,rss,nice --sort=-rss | grep -E 'maria|php' | head -6
systemctl show echo.slice -p MemoryMax -p CPUWeight; systemctl show mariadb echo-php -p Slice --value | tr '\n' ' '; echo

echo "== Repetir, apagar y encender"
E1=$(sha256sum < /opt/echo-mailer/api/bandeja/.env)
instalar >/dev/null; ver "se puede repetir" $? 0
ver "conserva las claves" "$(sha256sum < /opt/echo-mailer/api/bandeja/.env)" "$E1"
ver "conserva los datos" "$(mariadb -N promotion_system -e 'SELECT COUNT(*) FROM archivos WHERE campaña_id=900')" 2
ver "la sesión sigue" "$(codigo -H "Authorization: Bearer $L" $B/enviador/categorias.php)" 200
ver "una sola línea en Caddy" "$(grep -c echo-mailer /etc/caddy/Caddyfile)" 1
bash /opt/echo-mailer/despliegue/apagar.sh; ver "apagado" "$(codigo $B/registro/registro.php)" 502
ver "PrintCraft con Echo apagado" "$("${C[@]}" https://api.leprintcraft.test/api/v1/alphabets)" '["qwerty"]'
bash /opt/echo-mailer/despliegue/apagar.sh encender; sleep 2; ver "encendido" "$(codigo -H "Authorization: Bearer $L" $B/enviador/categorias.php)" 200
ver "PrintCraft nunca se reinició" "$(pids)" "$A"
echo; echo "Fallas: $fallas"; exit $((fallas > 0))
