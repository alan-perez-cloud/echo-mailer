# Versiones

El primer número cambia cuando la aplicación da un salto importante. El segundo, cuando se agrega algo nuevo. El tercero, cuando solo se corrige.

## 4.0.0, en desarrollo: Automatización confiable y uso en celular

Las campañas se programan con fecha, y las respuestas se leen, clasifican y contestan en 7 idiomas. Hay modo de prueba, registro de errores y reintentos.

Diseño nuevo para celular, tablet y computador. En la bandeja se puede editar la respuesta, adjuntar archivos y contestar al momento.

Las cuentas de envío tienen su propia pantalla y sus contraseñas se guardan cifradas.

Cada cuenta se puede probar con un botón, que envía un correo a la misma cuenta. También se prueba sola al lanzar y antes de cada lote: si falla, la campaña se pausa y queda escrito el motivo.

Estilo nuevo, Escenario: azul noche con luz dorada, paneles de cristal y letras propias.

Las fichas del artista se crean desde Archivos: se llenan los datos una vez, se copian en los idiomas elegidos y se aprueban una por una. Lo que queda vacío no aparece. Al aprobar cada una se crea su PDF y queda en Archivos.

El audio, el video y las fichas se suben desde Archivos y quedan en el servidor, con el nombre del grupo y del lanzamiento. Los videos muestran una miniatura.

Hay que entrar con usuario y contraseña, y la API no responde a nadie más. El registro de lo que hace el sistema se ve desde el panel.

Si Groq no responde, los mensajes quedan en Pendiente y se intenta más tarde. Ya no se clasifica buscando palabras.

La instalación del servidor, las tareas automáticas y el panel en Netlify están preparados en `despliegue/`.

Las claves salieron del código y ahora van en un archivo aparte. Hay que importar los cambios de `sql/`.

## 3.0.0, 17 de febrero de 2026: Orden por secciones y tareas automáticas

La API quedó separada por secciones y aparecieron las primeras tareas programadas, para enviar y para leer solo los correos nuevos.

La bandeja estrenó filtros, y las campañas muestran su estado.

## 2.0.0, 15 de diciembre de 2025: Envíos desde el servidor

Los correos se arman y se envían desde PHP, por lotes, en vez de depender del navegador.

La API pasó a formar parte del repositorio.

## 1.0.0, 24 de agosto de 2025: Primera versión funcional

Panel en Vue con API en PHP y base de datos: crear campañas, enviar, leer respuestas y guardar archivos por idioma.

## 0.1.0, 13 de julio de 2025: Prototipo

Las cuatro secciones conectadas al servidor, todavía sin automatizar.
