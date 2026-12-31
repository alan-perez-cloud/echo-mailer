"""Usa Echo como una persona, con el mouse y el teclado de verdad, y anota cada acción para el montaje.

Edge se abre como ventana de aplicación. Playwright solo se conecta para saber dónde está cada cosa en la pantalla.
Uso: python recorrido.py primero | grabar  (deja salida/eventos.jsonl)
"""
import json
import os
import subprocess
import sys
import time
from pathlib import Path

from playwright.sync_api import sync_playwright

import base
from mano import clic, escribir, ir, mover, pausa, puntero, pulsar, rueda

PANEL = "http://localhost:5173"
EDGE = os.environ.get("NAVEGADOR", r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe")
PERFIL = base.TRABAJO / "perfil"
VX, VY, VW, VH = 432, 28, 1056, 996          # ventana de Echo en el escritorio de 1920 × 1080
SALIDA = Path("salida")
AQUI = Path(__file__).parent


class Recorrido:
    def __init__(self, pw):
        self.pw = pw
        SALIDA.mkdir(exist_ok=True)
        self.f = open(SALIDA / "eventos.jsonl", "w", encoding="utf-8")
        self.dx = self.dy = 0
        self.partes, self.paso = None, "→"

    # ---------------------------------------------------------------- notas para el montaje

    def nota(self, tipo, **d):
        self.f.write(json.dumps({"ms": round(time.time() * 1000), "tipo": tipo, **d}, ensure_ascii=False) + "\n")
        self.f.flush()

    def plano(self, x, ancho=540, ya=False):
        """Borde izquierdo del encuadre, contado desde el borde izquierdo de la página."""
        self.nota("plano", x=self.dx + x, w=ancho, ya=ya)

    def vel(self, v):
        self.nota("vel", v=v)

    def rotulo(self, texto):
        self.nota("rotulo", texto=texto)

    def cortar(self):
        self.nota("cortar")

    def seguir(self):
        self.nota("seguir")

    # ---------------------------------------------------------------- navegador

    def abrir(self):
        PERFIL.mkdir(parents=True, exist_ok=True)
        self.proceso = subprocess.Popen([
            EDGE, f"--app={PANEL}/enviador-alterno", f"--user-data-dir={PERFIL}", "--remote-debugging-port=9222",
            f"--window-position={VX},{VY}", f"--window-size={VW},{VH}", "--lang=es-PE", "--no-first-run",
            "--no-default-browser-check", "--disable-features=Translate,msEdgeTranslate,msUndersideButton,msHubApps",
            "--disable-background-timer-throttling", *os.environ.get("NAVEGADOR_EXTRA", "").split()],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        for _ in range(120):
            try:
                self.nav = self.pw.chromium.connect_over_cdp("http://127.0.0.1:9222")
                paginas = [p for c in self.nav.contexts for p in c.pages if p.url.startswith(PANEL)]
                if paginas:
                    self.p = paginas[0]
                    break
                self.nav.close()
            except Exception:
                pass
            time.sleep(0.25)
        else:
            raise RuntimeError("El navegador no abrió")
        self.p.set_default_timeout(15000)
        self.p.on("pageerror", lambda e: print("ERROR de la página:", e, flush=True))
        self.p.route("**/i.ytimg.com/**", lambda o: o.fulfill(path=str(AQUI / "grupo.jpg"), content_type="image/jpeg"))
        if ruta := os.environ.get("RUTAS"):    # solo para ensayar sin internet
            exec(Path(ruta).read_text(), {"p": self.p})

    def calibrar(self):
        """Dónde empieza la página dentro de la pantalla: lo dice el propio mouse."""
        self.p.evaluate("addEventListener('mousemove', e => window.__m = [e.screenX - e.clientX, e.screenY - e.clientY])")
        for x in (980, 960, 970):
            ir(x, 560)
            time.sleep(0.15)
        self.dx, self.dy = self.p.evaluate("window.__m")
        print("página en", self.dx, self.dy, self.p.evaluate("[innerWidth, innerHeight, devicePixelRatio, navigator.language]"), flush=True)

    def sin_direccion(self):
        """Al pasar por un enlace el navegador muestra su dirección abajo: aquí no hace falta."""
        self.p.evaluate("""() => { const q = () => document.querySelectorAll('a[href^="/"]').forEach(a => {
            a.removeAttribute('href'); a.style.cursor = 'pointer' }); q();
            new MutationObserver(q).observe(document.body, { childList: true, subtree: true }) }""")

    def caja(self, q):
        q = self.p.locator(q).first if isinstance(q, str) else q
        q.wait_for(state="visible")
        antes = None
        for _ in range(40):          # que haya terminado de moverse
            c = q.bounding_box()
            if c == antes:
                break
            antes = c
            time.sleep(0.05)
        return self.dx + c["x"], self.dy + c["y"], c["width"], c["height"]

    def clic(self, q, accion):
        x, y, w, h = self.caja(q)
        self.nota("accion", nombre=accion, x=x, y=y, w=w, h=h)
        clic(x, y, w, h)

    def mira(self, q, fx=0.5, fy=0.5):
        x, y, w, h = self.caja(q)
        mover(x + w * fx, y + h * fy)

    def campo(self, q, texto, accion):
        self.clic(q, accion)
        pausa(0.2)
        escribir(texto)
        pausa(0.3)

    def elegir(self, q, letra, valor, accion):
        """Abre la lista y elige como quien la recorre con el teclado."""
        self.clic(q, accion)
        pausa(0.6)
        s = self.p.locator(q).first if isinstance(q, str) else q
        if letra:
            escribir(letra)
        else:
            pulsar("abajo")
        pausa(0.45)
        pulsar("enter")
        pausa(0.3)
        puesto = s.evaluate("e => e.options[e.selectedIndex].text")
        if valor not in puesto:
            print(f"AVISO: en {accion} quedó '{puesto}' y no '{valor}'", flush=True)
            s.select_option(label=valor)

    def saltar(self, ruta):
        """Cambio de pantalla fuera de cámara."""
        self.p.evaluate("r => document.querySelector('#app').__vue_app__.config.globalProperties.$router.push(r)", ruta)

    # ---------------------------------------------------------------- el recorrido

    def crear(self):
        p = self.p
        f = p.locator(".datos-camp")
        self.rotulo("Echo: promoción musical por correo")
        self.plano(250, ya=True)
        self.vel(1)
        pausa(2.3)
        self.rotulo("Nueva campaña: artista, lanzamiento y enlace")
        self.plano(0)
        self.vel(2.4)
        self.campo(f.locator("input").nth(0), "Cuarteto Lumbral", "artista")
        self.campo(f.locator("input").nth(2), "https://www.youtube.com/watch?v=CalleSinRlj", "enlace")
        self.elegir(f.locator("select").nth(2), None, "Cuarteto Lumbral", "cuenta")
        self.plano(490)
        self.elegir(f.locator("select").nth(0), "S", "Single", "tipo")
        self.campo(f.locator("input").nth(1), "Calle sin reloj", "nombre")
        self.elegir(f.locator("select").nth(1), "J", "Jazz", "género")
        pausa(0.3)

        self.rotulo("Eliges los medios: radios, podcasts y revistas")
        self.plano(0)
        self.vel(1.4)
        self.clic(p.get_by_role("button", name="Mostrar Contactos"), "mostrar contactos")
        p.locator(".la-tabla").wait_for()
        pausa(0.5)
        self.mira(".la-tabla", 0.3, 0.25)
        rueda(1, 5)
        pausa(0.5)
        self.vel(1)
        self.clic("#flexCheckIndeterminate", "elegir todos")
        pausa(1.5)
        self.plano(500)                       # país, tipo e idioma de cada medio
        self.mira(".la-tabla", 0.8, 0.45)
        pausa(1.7)

        self.rotulo("Cada medio recibe el correo en su idioma")
        self.plano(0)
        self.vel(1.6)
        rueda(-1, 6)
        self.clic(p.get_by_role("button", name="Previsualizar Correos"), "ver correo")
        modal = p.locator("#previewModal .modal-content")
        modal.wait_for()
        izq = self.caja(modal)[0] - self.dx - 20
        self.vel(1)
        self.plano(izq)
        pausa(2.0)
        self.vel(1.3)
        self.plano(izq + 260)
        self.clic(modal.get_by_role("button", name="JP", exact=True), "idioma JP")
        pausa(0.2)
        self.vel(1)
        self.plano(izq)                       # se lee desde el inicio de cada línea
        pausa(2.4)
        self.vel(1.6)
        self.plano(izq + 260)
        self.clic(modal.locator(".btn-close"), "cerrar correo")
        modal.wait_for(state="hidden")
        pausa(0.3)
        self.plano(0)
        self.clic(p.get_by_role("button", name="Agregar Seleccionados"), "agregar")
        pausa(0.6)
        self.vel(1.1)
        self.plano(270)
        self.clic("#confirmBtn", "confirmar")
        p.get_by_text("Se agregaron 12").wait_for()
        self.plano(500)
        pausa(1.7)
        self.vel(1.5)
        self.clic(p.locator(".toast.show .btn-close"), "cerrar aviso")   # tapa el menú
        pausa(0.4)

    def ficha(self):
        p = self.p
        base.cargar_ficha()
        self.rotulo("La ficha del grupo, lista en siete idiomas")
        self.vel(1.6)
        self.plano(400)
        self.clic(p.locator("nav.navbar .nav-link", has_text="Archivos"), "archivos")
        p.locator("#lanzamiento").wait_for()
        self.cortar()
        self.saltar(f"/ficha/{base.campana()}/revisar")
        p.locator(".de-copia .hoja").wait_for()
        time.sleep(3)
        self.plano(0, ya=True)
        self.vel(1)
        self.seguir()
        self.mira(".de-original", 0.55, 0.5)
        pausa(2.2)
        self.plano(500)
        self.mira(".de-copia", 0.5, 0.45)
        pausa(2.4)

    def programar(self):
        p = self.p
        self.rotulo("Programas el día y la hora")
        self.vel(1.6)
        self.plano(250)
        self.clic(p.locator("nav.navbar .nav-link", has_text="Campañas"), "campañas")
        b = p.get_by_role("button", name="Revisar y lanzar")
        b.wait_for()
        self.plano(500)
        base.cuenta_probada()
        self.clic(b, "revisar y lanzar")
        modal = p.locator("#modalLanzar .modal-content")
        modal.wait_for()
        x, _, w, _ = self.caja(modal)
        izq = x - self.dx - 20
        self.vel(1.2)
        self.plano(izq)
        pausa(1.6)
        fecha = p.locator("#fechaLanzamiento")
        x, y, w, h = self.caja(fecha)
        self.nota("accion", nombre="fecha", x=x, y=y, w=w, h=h)
        clic(x + 14, y, 14, h)
        pausa(0.4)
        for parte in self.orden_fecha():
            escribir(parte, teclas=True)
            pausa(0.25)
        if fecha.input_value() != "2027-01-19T10:00":
            print("AVISO: la fecha quedó", fecha.input_value(), flush=True)
            fecha.fill("2027-01-19T10:00")
        pausa(0.7)
        self.vel(1)
        self.plano(izq + 240)
        self.clic(modal.get_by_role("button", name="Programar", exact=True), "programar")
        p.get_by_text("Cancelar lanzamiento").first.wait_for()
        modal.wait_for(state="hidden")
        self.plano(500)
        pausa(2.4)

    def orden_fecha(self):
        orden = self.partes or ["day", "month", "year", "hour", "minute"]
        valor = {"day": "19", "month": "01", "year": "2027" + self.paso, "hour": "10", "minute": "00", "dayPeriod": "a"}
        return [valor[o] for o in orden if o in valor]

    def enviar(self):
        p = self.p
        self.cortar()
        base.empezar_envio()
        p.locator("nav.navbar .nav-link", has_text="Crear").click()
        p.locator("nav.navbar .nav-link", has_text="Campañas").click()
        p.get_by_text("En proceso").wait_for()
        time.sleep(1)
        self.rotulo("Los correos salen de a pocos, con pausas")
        self.plano(500, ya=True)
        self.vel(1)
        self.seguir()
        self.mira(p.locator(".status-text"), 0.5, 1.6)
        pausa(2.2)

    def espera_en_vivo(self, listo):
        """La bandeja se refresca sola; la espera no va en el video, el momento en que cambia sí."""
        pausa(0.5)
        self.cortar()
        # se reconstruye el último instante antes del cambio: se nota la hora y el montaje retrocede un poco
        fin = time.time() + 45
        while time.time() < fin:
            if listo():
                self.nota("seguir", antes=0.7)
                return
            time.sleep(0.03)
        raise RuntimeError("La bandeja no se refrescó")

    def bandeja(self):
        p = self.p
        base.terminar_envio()
        self.rotulo("Las respuestas llegan a una sola bandeja")
        self.vel(1.4)
        self.plano(100)
        self.clic(p.locator("nav.navbar .nav-link", has_text="Bandeja"), "bandeja")
        s = p.locator("select.campana")
        s.wait_for()
        pausa(0.4)
        self.plano(0)
        v = str(base.campana())
        if s.input_value() != v:
            self.elegir(s, None, "Calle sin reloj", "elegir campaña")
        pausa(0.8)
        self.vel(1)
        lista = p.locator(".mensajes")
        esta = lambda n: (lambda: lista.get_by_text(n).count() > 0)
        self.mira(".mensajes", 0.6, 0.9)
        base.llega("Radio Vereda Azul")
        self.espera_en_vivo(esta("Radio Vereda Azul"))
        pausa(1.6)
        base.llega("Onde Claire Jazz")
        self.espera_en_vivo(esta("Onde Claire Jazz"))
        pausa(1.6)

        self.rotulo("Echo entiende qué piden y lo envía solo")
        carta = p.locator(".card-message", has_text="Onde Claire")
        self.clic(carta, "abrir Francia")
        detalle = p.locator(".panel-detalle")
        izq = self.caja(detalle)[0] - self.dx - 14
        self.plano(izq)
        self.mira(detalle, 0.5, 0.3)
        pausa(2.0)
        self.mira(detalle, 0.45, 0.72)
        pausa(2.0)
        # momento clave: plano fijo de la lista, de Programado a Respondido
        self.plano(0)
        self.mira(carta, 0.75, 0.55)
        pausa(1.0)
        base.responder_solo()
        self.espera_en_vivo(lambda: carta.get_by_text("Respondido").count() > 0)
        pausa(2.0)

        self.rotulo("Si es un caso especial, lo respondes tú")
        self.clic(p.locator(".card-message", has_text="Radio Vereda"), "abrir España")
        self.plano(izq)
        cuadro = p.locator("#textoRespuesta")
        cuadro.wait_for()
        pausa(1.6)
        self.clic(cuadro, "escribir")
        pulsar("ctrl", "a")
        pausa(0.3)
        base.llega("Harbour Night Jazz")
        self.vel(2.3)
        escribir("Hola: claro que sí, con mucho gusto. El martes a las 11 nos queda perfecto.")
        pausa(0.3)
        self.vel(1)
        self.clic(p.get_by_role("button", name="Enviar ahora"), "enviar")
        p.get_by_text("Respuesta enviada").wait_for()
        self.plano(500)
        pausa(0.9)
        self.plano(0)
        pausa(1.2)

    def cierre(self):
        p = self.p
        self.rotulo("Al final, quién respondió y de qué país")
        self.vel(1.5)
        self.plano(250)
        self.clic(p.locator("nav.navbar .nav-link", has_text="Campañas"), "campañas otra vez")
        b = p.locator(".estadisticas button").first
        b.wait_for()
        self.plano(500)
        self.clic(b, "estadísticas")
        modal = p.locator("#modalEstadisticas .modal-content")
        modal.wait_for()
        x, _, w, _ = self.caja(modal)
        izq = x - self.dx
        self.vel(1)
        self.plano(izq - 20)
        self.mira(modal, 0.2, 0.6)
        pausa(2.4)
        self.plano(self.caja(modal.get_by_text("Respuestas por día"))[0] - self.dx - 24)
        self.mira(modal, 0.62, 0.8)
        pausa(3.0)

    def primero(self):
        """Primer inicio, fuera del video: sesión de demostración, tipografías en memoria y orden de la fecha."""
        self.abrir()
        self.p.evaluate("k => localStorage.setItem('echo-sesion', k)", base.LLAVE)
        for r in ("enviador-alterno", "campanas", "bandeja", "archivos"):
            self.p.goto(f"{PANEL}/{r}")
            self.p.wait_for_timeout(2500)
        self.p.screenshot(path=str(SALIDA / "primero.png"))
        self.calibrar()
        self.p.evaluate("""() => { const i = document.createElement('input'); i.type = 'datetime-local'; i.id = 'zz';
            i.style.cssText = 'position:fixed;top:300px;left:300px;width:400px;height:40px;z-index:9999'; document.body.append(i) }""")
        ordenes = (["day", "month", "year", "hour", "minute"], ["day", "month", "year", "hour", "minute", "dayPeriod"],
                   ["month", "day", "year", "hour", "minute", "dayPeriod"])
        for self.paso, self.partes in ((s, o) for s in ("→", "\t", "") for o in ordenes):
            self.p.locator("#zz").evaluate("e => { e.value = ''; e.blur() }")
            x, y, w, h = self.caja("#zz")
            clic(x + 14, y, 14, h)
            for parte in self.orden_fecha():
                escribir(parte, teclas=True)
            time.sleep(0.2)
            valor = self.p.locator("#zz").input_value()
            print("fecha con", self.partes, repr(self.paso), "->", valor, flush=True)
            if valor == "2027-01-19T10:00":
                (SALIDA / "fecha.json").write_text(json.dumps([self.partes, self.paso]))
                break
        self.p.evaluate("document.getElementById('zz').remove()")
        self.p.close()
        time.sleep(3)

    def grabar(self):
        a = SALIDA / "fecha.json"
        if a.exists():
            self.partes, self.paso = json.loads(a.read_text())
        ir(1560, 760)
        time.sleep(2.2)
        self.nota("inicio")
        self.cortar()
        self.abrir()
        self.p.locator(".datos-camp").wait_for()
        time.sleep(1.5)
        self.calibrar()
        self.sin_direccion()
        ir(1500, 700)
        mover(1180, 640)
        time.sleep(0.6)
        print('puntero', puntero(), flush=True)
        self.seguir()
        for escena in (self.crear, self.ficha, self.programar, self.enviar, self.bandeja, self.cierre):
            escena()
        self.nota("fin")


if __name__ == "__main__":
    with sync_playwright() as pw:
        r = Recorrido(pw)
        try:
            getattr(r, sys.argv[1])()
        except Exception as e:
            r.nota("error", detalle=str(e)[:500])
            try:
                r.p.screenshot(path=str(SALIDA / "error.png"))
            except Exception:
                pass
            raise
