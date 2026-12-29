# Poner Echo Mailer en producción

El panel va en Netlify. La API, la base de datos y las tareas automáticas van en el mismo servidor de PrintCraft, aparte de él.

Los medios reciben enlaces con la dirección de Netlify, nunca con la del servidor.

## Cómo se protege PrintCraft

Echo tiene su propio usuario, su carpeta (`/opt/echo-mailer`), su base de datos y su PHP.

Todo Echo corre con prioridad baja y no puede pasar de 380 MB de memoria. Si se pasa, se corta Echo y no PrintCraft.

El instalador comprueba PrintCraft antes de empezar y después de cada paso. Si algo cambia, se detiene, y si fue en Caddy lo deshace.

Los PDF de las fichas se crean en el navegador, así que el servidor no necesita Chrome.

## Orden

1. **Dominio de la API:** un registro DNS tipo A que apunte a la IP del servidor.
2. **Netlify:** conectar el repositorio para saber la dirección del panel.
3. **Extensión del correo:** `despliegue/compilar-imap.sh`, en un contenedor de Amazon Linux 2023. Nunca en el servidor.
4. **Servidor:** `sudo IMAP_SO=/tmp/imap.so bash instalar.sh DOMINIO https://el-panel.netlify.app RAMA`
5. **Tokens y usuario:** los dos pasos que el instalador muestra al final.
6. **Netlify otra vez:** poner el dominio en `netlify.toml` y en la variable `VITE_API`.
7. **Prueba:** una campaña a correos propios, con `MODO_PRUEBA=1`.
8. **Campaña real:** recién ahí, `MODO_PRUEBA=0`.

## Traer los datos de la computadora

Exportar la base en phpMyAdmin e importarla en el servidor.
Copiar también `CLAVE_CUENTAS` del `.env` local, o volver a escribir las contraseñas de las cuentas.

Los audios, videos y fichas se suben otra vez desde el panel, para que sus enlaces salgan con la dirección nueva.

## Apagar y encender

`sudo bash /opt/echo-mailer/despliegue/apagar.sh` apaga Echo sin borrar nada. Con `encender` al final, vuelve.

## Registros

`journalctl -u echo-php -u echo-envio -u echo-lectura -u echo-respuestas`
