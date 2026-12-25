# Dónde van los secretos

Ninguna contraseña ni token va en el código.
Cada secreto tiene un solo lugar, y ninguno se sube al repo.

## Tokens de Groq

Van en `api/bandeja/.env`, que lee `api/bandeja/ia_update.php`.
Para crearlo, copiar `api/bandeja/.env.example` como `.env` y poner los tokens reales.

`.gitignore` impide que el `.env` se suba.
`api/.htaccess` impide que Apache lo muestre en el navegador.

## Contraseñas de correo (SMTP e IMAP)

Están en la base de datos, tabla `email_accounts`, columna `password`.
Se guardan cifradas. La clave es `CLAVE_CUENTAS`, en `api/bandeja/.env`, y se crea sola al abrir Cuentas por primera vez.

Conviene guardar una copia de ese `.env` en un lugar seguro: si la clave se pierde, hay que volver a escribir las contraseñas.

Las leen los scripts de envío y el cron de IMAP.
`api/config/credenciales.php` ya no devuelve esa columna.

## Contraseñas de usuario

Se guarda solo el hash, nunca la contraseña.
Para generarlo: `php api/auth/crear_usuario.php`. La pide por consola y no funciona desde el navegador.

## Base de datos

`api/config/conexion.php` usa el usuario `root` sin contraseña, el valor por defecto de XAMPP.
Si algún día lleva una contraseña real, debe pasar antes a un `.env`.
