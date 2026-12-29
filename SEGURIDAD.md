# Dónde van los secretos

Ninguna contraseña ni token va en el código.
Cada secreto tiene un solo lugar, y ninguno se sube al repo.

## Tokens de Groq

Van en `api/bandeja/.env`, que lee `api/config/entorno.php`.
Para crearlo, copiar `api/bandeja/.env.example` como `.env` y poner los tokens reales.

`.gitignore` impide que el `.env` se suba.
`api/.htaccess` impide que Apache lo muestre en el navegador.

## Contraseñas de correo (SMTP e IMAP)

Están en la base de datos, tabla `email_accounts`, columna `password`.
Se guardan cifradas. La clave es `CLAVE_CUENTAS`, en `api/bandeja/.env`, y se crea sola al abrir Cuentas por primera vez.

Conviene guardar una copia de ese `.env` en un lugar seguro: si la clave se pierde, hay que volver a escribir las contraseñas.

Las leen los scripts de envío y el cron de IMAP.
`api/config/credenciales.php` ya no devuelve esa columna.

## Entrar al panel

Un solo usuario, con su contraseña guardada como hash.
La primera vez se crea en la pantalla de entrada, solo desde la misma computadora.

En el servidor, o si se olvida la contraseña: `php api/auth/crear_usuario.php`. La pide por consola y no funciona desde el navegador.

Cinco intentos fallidos bloquean esa dirección 15 minutos.
Cada endpoint empieza con `config/entrada.php`, que pide la sesión. Uno nuevo sin esa línea no funciona, en vez de quedar abierto.

Los archivos que van a los medios (audio, video y fichas) sí se abren sin sesión: su dirección no se puede adivinar.

## Base de datos

`api/config/conexion.php` usa los valores de XAMPP.
En el servidor se cambian en `api/bandeja/.env`: `DB_HOST`, `DB_USER`, `DB_PASS` y `DB_NAME`.
