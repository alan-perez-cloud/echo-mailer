"""Dibuja un rótulo (texto en pantalla) como PNG transparente: franja azul petróleo semitransparente, letra blanca.
Si no cabe en el ancho dado, el texto pasa a dos líneas."""
from PIL import Image, ImageDraw, ImageFont

FUENTE = "/usr/share/fonts/opentype/inter/Inter-SemiBold.otf"
FONDO = (27, 43, 48, 222)      # #1B2B30, como la barra de tareas
ACENTO = (240, 128, 112, 255)  # coral del sol del fondo de pantalla


def _lineas(texto, f, ancho):
    if f.getlength(texto) <= ancho:
        return [texto]
    palabras, mejor = texto.split(), None
    for i in range(1, len(palabras)):
        a, b = " ".join(palabras[:i]), " ".join(palabras[i:])
        m = max(f.getlength(a), f.getlength(b))
        if mejor is None or m < mejor[0]:
            mejor = (m, [a, b])
    return mejor[1]


def rotulo(texto, tam=34, ancho_max=10_000):
    f = ImageFont.truetype(FUENTE, tam)
    px, py, barra = int(tam * 0.8), int(tam * 0.55), max(4, tam // 7)
    lineas = _lineas(texto, f, ancho_max - 2 * px - barra)
    alto_linea = int(tam * 1.25)
    asc = f.getbbox("Ág")[1]
    tw = int(max(f.getlength(l) for l in lineas))
    th = alto_linea * (len(lineas) - 1) + (f.getbbox("Ág")[3] - asc)
    w, h = tw + 2 * px + barra, th + 2 * py
    img = Image.new("RGBA", (w, h), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.rounded_rectangle((0, 0, w - 1, h - 1), radius=min(h // 2 - 2, int(tam * 0.9)), fill=FONDO)
    d.rounded_rectangle((px // 2, py, px // 2 + barra, h - py), radius=barra // 2, fill=ACENTO)
    for i, l in enumerate(lineas):
        d.text((px + barra, py - asc + i * alto_linea), l, font=f, fill=(255, 255, 255, 255))
    return img


def poner(cuadro, texto, y_centro, tam, margen=60):
    r = rotulo(texto, tam, cuadro.width - 2 * margen)
    x = (cuadro.width - r.width) // 2
    cuadro = cuadro.convert("RGBA")
    cuadro.alpha_composite(r, (x, int(y_centro - r.height / 2)))
    return cuadro.convert("RGB")
