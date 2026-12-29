# Poner Echo Mailer en producción

El panel va en Netlify. La API, la base de datos y las tareas automáticas van en un servidor Lightsail.

Los medios reciben enlaces con la dirección de Netlify. Un enlace con la IP suelta parece correo basura.

## Orden

1. **Lightsail:** instancia Ubuntu 24.04 de 1 GB, IP fija, y puertos 80 y 443 abiertos.
2. **Netlify:** conectar el repositorio para saber la dirección del panel.
3. **Servidor:** `sudo bash instalar.sh IP https://el-panel.netlify.app`
4. **Tokens y usuario:** los dos pasos que el instalador muestra al final.
5. **Netlify otra vez:** poner la IP en `netlify.toml` y en la variable `VITE_API`.
6. **Prueba:** una campaña a correos propios, con `MODO_PRUEBA=1`.
7. **Campaña real:** recién ahí, `MODO_PRUEBA=0`.

## Traer los datos de la computadora

Exportar la base en phpMyAdmin e importarla en el servidor.
Copiar también `CLAVE_CUENTAS` del `.env` local, o volver a escribir las contraseñas de las cuentas.

Los audios, videos y fichas se suben otra vez desde el panel, para que sus enlaces salgan con la dirección nueva.
