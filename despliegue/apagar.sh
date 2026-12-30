#!/usr/bin/env bash
# Apaga Echo Mailer sin tocar PrintCraft ni borrar datos. Para encenderlo otra vez: sudo bash apagar.sh encender
set -euo pipefail
[ "$EUID" -eq 0 ] || { echo "Hay que usar sudo"; exit 1; }
PARTES="echo-envio.timer echo-lectura.timer echo-respuestas.timer echo-programadas.timer echo-copia.timer echo-php.service mariadb.service"
if [ "${1:-}" = encender ]; then
  systemctl enable -q --now $PARTES && echo "Echo está encendido"
else
  systemctl disable -q --now $PARTES
  systemctl stop echo-envio.service echo-lectura.service echo-respuestas.service echo-programadas.service
  echo "Echo está apagado. Sus datos siguen guardados"
fi
