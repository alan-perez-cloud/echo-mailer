"""Mouse y teclado como los usa una persona. En Windows mueve los de verdad; en Linux sirve para ensayar (xdotool)."""
import ctypes
import math
import random
import subprocess
import sys
import time

AZAR = random.Random(7)
WINDOWS = sys.platform == "win32"

if WINDOWS:
    from ctypes import wintypes
    u32 = ctypes.windll.user32
    u32.SetProcessDPIAware()

    class _Tecla(ctypes.Structure):
        _fields_ = [("wVk", wintypes.WORD), ("wScan", wintypes.WORD), ("dwFlags", wintypes.DWORD),
                    ("time", wintypes.DWORD), ("dwExtraInfo", ctypes.c_void_p)]

    class _Raton(ctypes.Structure):
        _fields_ = [("dx", wintypes.LONG), ("dy", wintypes.LONG), ("mouseData", wintypes.DWORD),
                    ("dwFlags", wintypes.DWORD), ("time", wintypes.DWORD), ("dwExtraInfo", ctypes.c_void_p)]

    class _Union(ctypes.Union):
        _fields_ = [("ki", _Tecla), ("mi", _Raton)]

    class _Entrada(ctypes.Structure):
        _fields_ = [("type", wintypes.DWORD), ("u", _Union)]

    def _enviar(e):
        u32.SendInput(1, ctypes.byref(e), ctypes.sizeof(_Entrada))

    def _tecla(vk=0, letra=0, soltar=False):
        _enviar(_Entrada(1, _Union(ki=_Tecla(vk, letra, (2 if soltar else 0) | (4 if letra else 0), 0, None))))

    def _boton(bandera, dato=0):
        _enviar(_Entrada(0, _Union(mi=_Raton(0, 0, dato & 0xFFFFFFFF, bandera, 0, None))))

    VK = {"enter": 13, "tab": 9, "abajo": 40, "derecha": 39, "ctrl": 17, "a": 65, "borrar": 8, "escape": 27}

    def donde():
        p = wintypes.POINT()
        u32.GetCursorPos(ctypes.byref(p))
        return p.x, p.y

    def ir(x, y):
        # como un mouse de verdad: con SetCursorPos, Windows deja el puntero oculto en una máquina sin mouse
        ancho, alto = u32.GetSystemMetrics(0), u32.GetSystemMetrics(1)
        _enviar(_Entrada(0, _Union(mi=_Raton(math.ceil(int(x) * 65536 / ancho), math.ceil(int(y) * 65536 / alto), 0, 0x8001, 0, None))))

    def puntero():
        class _Info(ctypes.Structure):
            _fields_ = [("cbSize", wintypes.DWORD), ("flags", wintypes.DWORD), ("h", ctypes.c_void_p), ("p", wintypes.POINT)]
        i = _Info()
        i.cbSize = ctypes.sizeof(i)
        u32.GetCursorInfo(ctypes.byref(i))
        return {0: "OCULTO", 1: "visible"}.get(i.flags, "SUPRIMIDO")

    def _bajar():
        _boton(2)

    def _subir():
        _boton(4)

    def _girar(pasos):
        _boton(0x0800, -120 * pasos)

    def _letra(ch):
        _tecla(letra=ord(ch))
        time.sleep(0.02 + AZAR.random() * 0.03)
        _tecla(letra=ord(ch), soltar=True)

    def pulsar(*teclas):
        for t in teclas:
            _tecla(VK.get(t) or ord(t.upper()))
        time.sleep(0.05)
        for t in reversed(teclas):
            _tecla(VK.get(t) or ord(t.upper()), soltar=True)
else:
    def _x(*a):
        return subprocess.run(["xdotool", *map(str, a)], capture_output=True, text=True).stdout

    def donde():
        d = dict(l.split("=") for l in _x("getmouselocation", "--shell").split())
        return int(d["X"]), int(d["Y"])

    def ir(x, y):
        _x("mousemove", int(x), int(y))

    def puntero():
        return "visible"

    def _bajar():
        _x("mousedown", 1)

    def _subir():
        _x("mouseup", 1)

    def _girar(pasos):
        _x("click", "--repeat", abs(pasos) * 2, 5 if pasos > 0 else 4)

    def _letra(ch):
        _x("type", "--delay", 0, ch)

    XK = {"enter": "Return", "tab": "Tab", "abajo": "Down", "derecha": "Right", "ctrl": "ctrl", "borrar": "BackSpace", "escape": "Escape"}

    def pulsar(*teclas):
        _x("key", "+".join(XK.get(t, t) for t in teclas))


def pausa(s, vaiven=0.15):
    time.sleep(s * (1 + (AZAR.random() - 0.5) * 2 * vaiven))


def mover(x, y):
    """Curva y aceleración suave, como una mano."""
    x0, y0 = donde()
    dist = math.hypot(x - x0, y - y0)
    if dist < 3:
        return
    dura = min(0.95, 0.26 + dist * 0.00055) + AZAR.random() * 0.12
    lado = (AZAR.random() - 0.5) * min(160, dist * 0.35)
    cx = (x0 + x) / 2 - (y - y0) / dist * lado
    cy = (y0 + y) / 2 + (x - x0) / dist * lado
    inicio = time.perf_counter()
    while True:
        t = min(1.0, (time.perf_counter() - inicio) / dura)
        e = 4 * t ** 3 if t < 0.5 else 1 - (-2 * t + 2) ** 3 / 2
        ir(round((1 - e) ** 2 * x0 + 2 * (1 - e) * e * cx + e * e * x), round((1 - e) ** 2 * y0 + 2 * (1 - e) * e * cy + e * e * y))
        if t >= 1:
            break
        time.sleep(0.008)


def clic(x, y, w, h):
    """Un punto cerca del centro, nunca exacto."""
    mover(x + w / 2 + (AZAR.random() - 0.5) * min(w * 0.3, 40), y + h / 2 + (AZAR.random() - 0.5) * min(h * 0.3, 8))
    pausa(0.16, 0.4)
    _bajar()
    time.sleep(0.06 + AZAR.random() * 0.07)
    _subir()


def rueda(pasos, veces=1):
    for _ in range(veces):
        _girar(pasos)
        pausa(0.16, 0.4)


def escribir(texto, teclas=False):
    """Con teclas=True pulsa la tecla física: los campos de fecha no aceptan otra cosa."""
    for ch in texto:
        if teclas:
            pulsar({"\t": "tab", "→": "derecha"}.get(ch, ch))
        else:
            _letra(ch)
        espera = 0.05 + AZAR.random() * 0.085
        if ch == " ":
            espera += 0.05 + AZAR.random() * 0.1
        if AZAR.randrange(16) == 0:
            espera += 0.2 + AZAR.random() * 0.25
        time.sleep(espera)
