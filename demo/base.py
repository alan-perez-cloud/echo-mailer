"""La base de datos de ejemplo del video: todo es inventado."""
import hashlib
import json
import os
import shlex
import shutil
import subprocess
import unicodedata
from pathlib import Path

from datos_ficha import ES, TR

AQUI = Path(__file__).parent
RAIZ = AQUI.parent
TRABAJO = Path(os.environ.get("TRABAJO", RAIZ / "trabajo"))
MYSQL = shlex.split(os.environ.get("MYSQL", "mysql -uroot"))
PHP = shlex.split(os.environ.get("PHP", "php"))
LLAVE = "ab" * 32   # sesión de demostración: solo existe en la base de esta máquina

MEDIOS = [("Radio Vereda Azul", "Radio", "Spain", "Spanish"), ("Onde Claire Jazz", "Radio", "France", "French"),
          ("Harbour Night Jazz", "Radio", "UK", "English"), ("Le Quai du Swing", "Podcast", "Belgium", "French"),
          ("Nachtlinie Jazz", "Radio", "Germany", "English"), ("Siniy Kvadrat Jazz", "Radio", "Russia", "Russian"),
          ("Yoru no Jazz Techo", "Magazine", "Japan", "Japanese"), ("Seoul Midnight Jazz", "Podcast", "South Korea", "Korean"),
          ("Vechirniy Jazz", "Radio", "Ukraine", "Ukrainian"), ("Jazz sob a Ponte", "Radio", "Brazil", "English"),
          ("Nordlys Jazzrevy", "Magazine", "Norway", "English"), ("Montréal Minuit Jazz", "Radio", "Canada", "French")]
MENSAJES = {
    "Radio Vereda Azul": (2, 0, 0, 0, "Hola, nos gustó mucho el tema. ¿Podríamos hacerles una entrevista la próxima semana?"),
    "Harbour Night Jazz": (1, 1, 1, 0, "Hello, lovely track! Could you send us the WAV and the video?"),
    "Onde Claire Jazz": (0, 1, 0, 1, "Bonjour,\n\nMerci pour votre message. « Calle sin reloj » nous plaît beaucoup. "
                         "Pourriez-vous nous envoyer l’audio en haute qualité et la fiche du groupe ?\n\nCordialement,\nClaire"),
}


def sql(q, base="echo_demo"):
    r = subprocess.run([*MYSQL, "--default-character-set=utf8mb4", "-N", *([base] if base else [])],
                       input=("SET NAMES utf8mb4; SET time_zone='-05:00';\n" + q).encode(), capture_output=True)
    if r.returncode:
        raise RuntimeError(r.stderr.decode(errors="replace") + "\n" + q[:300])
    return r.stdout.decode()


def t(v):
    return "'" + v.replace("\\", "\\\\").replace("'", "''") + "'"


def correo_de(nombre):
    limpio = unicodedata.normalize("NFD", nombre.lower())
    return "info@" + "".join(c for c in limpio if c.isascii() and c.isalnum()) + ".example"


def crear():
    sql("DROP DATABASE IF EXISTS echo_demo; CREATE DATABASE echo_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;", None)
    esquema = (RAIZ / "sql/promotion_system.sql").read_text(encoding="utf-8")
    sql("SET FOREIGN_KEY_CHECKS=0;\n" + esquema)
    for i in ("esp", "fr", "en", "ru", "uk", "ko", "jp"):
        if not sql(f"SELECT 1 FROM respuestas_plantillas WHERE idioma='{i}'").strip():
            sql(f"INSERT INTO respuestas_plantillas (idioma,prefijo,respuesta,despedida) VALUES ('{i}','Re:','','')")
    sql((RAIZ / "sql/respuestas-naturales.sql").read_text(encoding="utf-8"))
    for n, tipo, pais, idioma in MEDIOS:
        c = correo_de(n)
        sql(f"INSERT INTO media_contacts (name,email,test_email,media_type,music_genre,country,language,secondary_language) "
            f"VALUES ({t(n)},'{c}','{c}','{tipo}','Jazz','{pais}','{idioma}','{idioma}')")
    sql("INSERT INTO email_accounts (sender_name,email,password,smtp_host,smtp_port,imap_host,imap_port,encryption,probada_el,prueba_envio,prueba_lectura) "
        "VALUES ('Cuarteto Lumbral','info@cuartetolumbral.example','demo','127.0.0.1',2525,'127.0.0.1',993,'',NOW(),1,1)")
    sql(f"INSERT INTO users (id,username,password) VALUES (1,'demo','x'); INSERT INTO sesiones VALUES "
        f"('{hashlib.sha256(LLAVE.encode()).hexdigest()}',1,NOW()+INTERVAL 5 DAY)")


def campana():
    return int(sql("SELECT MAX(id) FROM campañas").strip())


def cargar_ficha():
    """La ficha del grupo y sus archivos, como quedan después de aprobarla."""
    v = campana()
    api = "http://localhost:8080/api"
    j = lambda d: t(json.dumps(d, ensure_ascii=False))
    sql(f"INSERT INTO fichas (id_campaña,idioma,original,datos,aprobada_el) VALUES ({v},'esp',1,{j(ES)},NOW())")
    for i in ("fr", "en", "ru", "uk", "ko", "jp"):
        sql(f"INSERT INTO fichas (id_campaña,idioma,original,datos,aprobada_el) VALUES ({v},'{i}',0,{j(TR)},NOW())")
    for tipo, i, ruta in [("audio", None, "archivos/subidos/a1b2c3d4e5f6/Cuarteto-Lumbral-Calle-sin-reloj.wav"),
                          ("video", None, "archivos/subidos/b2c3d4e5f6a1/Cuarteto-Lumbral-Calle-sin-reloj.mp4"),
                          *[("ficha", i, f"fichas/pdf/Cuarteto-Lumbral-{i}.pdf") for i in ("esp", "fr", "en", "ru", "uk", "ko", "jp")]]:
        sql(f"INSERT INTO archivos (campaña_id,tipo,idioma,url) VALUES ({v},'{tipo}',{t(i) if i else 'NULL'},'{api}/{ruta}')")


def cuenta_probada():
    """Aquí no hay buzón que leer: la última prueba de la cuenta queda como buena."""
    sql("UPDATE email_accounts SET probada_el=NOW(), prueba_envio=1, prueba_lectura=1, prueba_error=NULL")


def empezar_envio(enviados=3):
    """Lo que hace la tarea automática al llegar la hora: la campaña arranca y salen los primeros correos."""
    v = campana()
    sql(f"UPDATE campañas SET activa=3, programada_para=NULL WHERE id={v}; "
        f"UPDATE enviados SET estado=1, fecha_envio=NOW() WHERE campaña_id={v} ORDER BY id LIMIT {enviados}")


def terminar_envio():
    v = campana()
    sql(f"UPDATE enviados SET estado=1, fecha_envio=NOW() WHERE campaña_id={v}; UPDATE campañas SET activa=1 WHERE id={v}")


def llega(nombre):
    v = campana()
    estado, a, vi, f, texto = MENSAJES[nombre]
    sql(f"INSERT INTO bandejas_campaña (id_campaña,id_contacto,nombre,asunto,idioma,fecha,mensaje,replica,estado,inc_audio,inc_video,inc_ficha) "
        f"SELECT {v},id,name,'Re: Cuarteto Lumbral, Calle sin reloj',secondary_language,NOW(),{t(texto)},0,{estado},{a},{vi},{f} "
        f"FROM media_contacts WHERE name={t(nombre)}")


def responder_solo():
    """La misma función que usa la tarea automática del servidor, contra el correo de mentira."""
    v = campana()
    codigo = ("chdir($argv[1]); require 'vendor/autoload.php'; foreach (['conexion','logs','modo_prueba','adjuntos','responder'] as $f) "
              "require_once \"config/$f.php\"; echo json_encode(responderCampana(conectar(), (int) $argv[2]));")
    r = subprocess.run([*PHP, "-r", codigo, "--", str(TRABAJO / "api"), str(v)], capture_output=True, text=True)
    print("respuesta automática:", r.stdout[-300:], r.stderr[-300:], flush=True)


def preparar_api():
    api = TRABAJO / "api"
    shutil.rmtree(api, ignore_errors=True)
    shutil.copytree(RAIZ / "api", api, ignore=shutil.ignore_patterns("vendor", ".env", "*.txt"))
    shutil.copytree(os.environ.get("VENDOR", RAIZ / "vendor"), api / "vendor")
    (api / "bandeja/.env").write_text("MODO_PRUEBA=0\nDB_HOST=127.0.0.1\nDB_NAME=echo_demo\n"
                                      + os.environ.get("ENV_EXTRA", "DB_USER=root\nDB_PASS=\n"), encoding="utf-8")
    (api / "fichas/fotos").mkdir(exist_ok=True)
    shutil.copy(AQUI / "grupo.jpg", api / "fichas/fotos/lumbral.jpg")


if __name__ == "__main__":
    preparar_api()
    crear()
    print("Base lista:", sql("SELECT COUNT(*) FROM media_contacts").strip(), "medios")
