#!/usr/bin/env bash
# Compila la extensión de PHP que lee el correo: Amazon Linux 2023 no la trae.
# Se ejecuta dentro de un contenedor con la MISMA versión del servidor, nunca en el servidor.
# La versión la dice el servidor con: rpm -q --qf '%{VERSION}' system-release
#   docker run --rm -v "$PWD":/obra amazonlinux:VERSION bash /obra/despliegue/compilar-imap.sh   -> imap.so
set -euo pipefail
PHP=8.5
IMAP_PHP=1.0.3
SALIDA=${SALIDA:-/obra/imap.so}

dnf install -y -q php$PHP-devel php$PHP-cli gcc make tar gzip patch diffutils findutils openssl-devel pam-devel >/dev/null
cd "$(mktemp -d)"

# biblioteca de correo, con los arreglos para OpenSSL 3
curl -fsSL https://github.com/static-php/imap/archive/refs/heads/master.tar.gz | tar xz --one-top-level=c --strip-components=1
( cd c && touch ip6 && (yes || true) | make lnp SSLTYPE=nopwd SSLDIR=/etc/pki/tls SSLINCLUDE=/usr/include/openssl SSLLIB=/usr/lib64 \
    EXTRACFLAGS="-fPIC -O2 -std=gnu17 -Wno-error -Wno-implicit-function-declaration -Wno-incompatible-pointer-types" ) > c.log 2>&1 || { tail -40 c.log; exit 1; }
mkdir -p lib/include lib/lib
cp c/c-client/*.h lib/include/ && cp c/c-client/c-client.a lib/lib/libc-client.a

curl -fsSL https://pecl.php.net/get/imap-$IMAP_PHP.tgz | tar xz
cd imap-$IMAP_PHP
{ phpize && ./configure --with-imap="$(dirname "$PWD")/lib" --with-imap-ssl && make -j2; } > ../php.log 2>&1 || { tail -40 ../php.log; exit 1; }
strip --strip-unneeded modules/imap.so
cp modules/imap.so "$SALIDA"
php -d extension="$SALIDA" -r 'exit(function_exists("imap_open") ? 0 : 1);'
echo "imap.so lista: $(stat -c %s "$SALIDA") bytes"
