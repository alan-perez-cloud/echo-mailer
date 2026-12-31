"""Arma los dos videos con la grabación y eventos.jsonl (lo que anotó recorrido.py).

- vertical.mp4: 1080 × 1920, recorte de 540 × 960 ampliado 2×, que sigue la acción; más rápido al escribir.
- horizontal.mp4: 1920 × 1080 a velocidad real.
Los dos llevan los mismos rótulos y la música repetida sin cortes.

Uso: python montar.py salida/ destino/ [musica.mp3]
"""
import json
import subprocess
import sys
from pathlib import Path

import numpy as np
from PIL import Image

sys.path.insert(0, str(Path(__file__).parent))
from rotulo import rotulo  # noqa: E402

ANCHO, ALTO, FPS = 1920, 1080, 30
CY = 540                              # centro vertical del recorte de 960
MARCA = (1700, 970, 1920, 1030)       # "Test Mode" de Windows
QUIETO = 2.0                          # al final, la última imagen
VUELTA, EMPALME = 16.0, 0.8           # el tema va a 120 pulsos: 8 compases son 16 s


def leer(carpeta):
    t0 = int((carpeta / "inicio.txt").read_text())
    ev = [json.loads(x) for x in (carpeta / "eventos.jsonl").read_text(encoding="utf-8").splitlines()]
    for e in ev:
        e["t"] = (e["ms"] - t0) / 1000
    return ev


def tramos(ev):
    """Partes de la grabación que van al video."""
    partes, desde = [], None
    for e in ev:
        if e["tipo"] == "seguir":
            desde = e["t"] - e.get("antes", 0)
        elif e["tipo"] == "cortar" and desde is not None:
            partes.append((desde, e["t"]))
            desde = None
        elif e["tipo"] == "fin":
            partes.append((desde, e["t"]))
    return partes


def ultimo(ev, tipo, t):
    e = None
    for x in ev:
        if x["t"] > t:
            break
        if x["tipo"] == tipo:
            e = x
    return e


def parche(fondo):
    img = Image.open(fondo).convert("RGB")
    k = max(ANCHO / img.width, ALTO / img.height)
    w, h = round(img.width * k), round(img.height * k)
    img = img.resize((w, h), Image.LANCZOS)
    x, y = (w - ANCHO) // 2, (h - ALTO) // 2
    return np.asarray(img.crop((x + MARCA[0], y + MARCA[1], x + MARCA[2], y + MARCA[3])))


def componer(destino, img, x, y, op):
    if op <= 0:
        return
    a = img[:, :, 3:4].astype(np.float32) / 255 * op
    h, w = img.shape[:2]
    z = destino[y:y + h, x:x + w].astype(np.float32)
    destino[y:y + h, x:x + w] = (z * (1 - a) + img[:, :, :3] * a).astype(np.uint8)


def codificador(ruta, w, h):
    return subprocess.Popen(["ffmpeg", "-loglevel", "error", "-y", "-f", "rawvideo", "-pix_fmt", "rgb24", "-s", f"{w}x{h}",
                             "-r", str(FPS), "-i", "-", "-vf", f"tpad=stop_mode=clone:stop_duration={QUIETO}", "-c:v", "libx264",
                             "-preset", "medium", "-crf", "18", "-pix_fmt", "yuv420p", str(ruta)], stdin=subprocess.PIPE)


def musica(tema, dura, destino):
    """Repite el tema al compás: cada vuelta entra mientras la anterior se va, y nunca queda en silencio."""
    sr = 48000
    crudo = subprocess.run(["ffmpeg", "-loglevel", "error", "-i", str(tema), "-ac", "2", "-ar", str(sr), "-f", "f32le", "-"],
                           capture_output=True, check=True).stdout
    vuelta, empalme = round(VUELTA * sr), round(EMPALME * sr)
    pieza = np.frombuffer(crudo, np.float32).reshape(-1, 2)[:vuelta + empalme]
    curva = np.sin(np.linspace(0, np.pi / 2, empalme))[:, None]
    pista = np.zeros((round(dura * sr) + 2 * len(pieza), 2), np.float32)
    for i, ini in enumerate(range(0, round(dura * sr), vuelta)):
        p = pieza.copy()
        p[-empalme:] *= curva[::-1]
        if i:
            p[:empalme] *= curva
        pista[ini:ini + len(p)] += p
    subprocess.run(["ffmpeg", "-loglevel", "error", "-y", "-f", "f32le", "-ar", str(sr), "-ac", "2", "-i", "-", "-af",
                    f"loudnorm=I=-18:TP=-1.5:LRA=11,aresample=48000,afade=t=in:d=1.5,afade=t=out:st={dura - 2.5:.3f}:d=2.5",
                    "-t", f"{dura:.3f}", str(destino)], input=pista[:round(dura * sr)].tobytes(), check=True)


def main():
    carpeta, destino = Path(sys.argv[1]), Path(sys.argv[2])
    tema = sys.argv[3] if len(sys.argv) > 3 else None
    destino.mkdir(parents=True, exist_ok=True)
    ev, tapa = leer(carpeta), parche(Path(__file__).parent / "fondo.jpg")

    # qué cuadros de la grabación van en cada versión
    fuente, vertical = [], []          # n.º de cuadro; repeticiones en el vertical (0 si se salta)
    reloj = salida_v = 0.0
    for a, b in tramos(ev):
        for n in range(round(a * FPS), round(b * FPS)):
            t = n / FPS
            v = ultimo(ev, "vel", t)
            reloj += 1 / FPS / (v["v"] if v else 1)
            veces = 0
            while reloj >= salida_v:
                salida_v += 1 / FPS
                veces += 1
            fuente.append(n)
            vertical.append(veces)
    acum = np.cumsum([0] + vertical)
    n_v, n_h = int(acum[-1]), len(fuente)

    # rótulos: desde que se anuncian hasta el siguiente
    marcas = [e for e in ev if e["tipo"] == "rotulo"] + [{"t": 1e9}]
    rot = []
    for e, sig in zip(marcas, marcas[1:]):
        i = next((k for k, n in enumerate(fuente) if n / FPS >= e["t"]), None)
        j = next((k for k, n in enumerate(fuente) if n / FPS >= sig["t"]), len(fuente))
        rot.append((i, j, int(acum[i]), int(acum[j]) if j < len(fuente) else n_v + 999,
                    np.asarray(rotulo(e["texto"], 34, ANCHO - 120)), np.asarray(rotulo(e["texto"], 50, 1080 - 120))))

    lector = subprocess.Popen(["ffmpeg", "-loglevel", "error", "-i", str(carpeta / "crudo.mp4"), "-vf", f"fps={FPS}", "-f", "rawvideo",
                               "-pix_fmt", "rgb24", "-"], stdout=subprocess.PIPE)
    sin_h, sin_v = destino / "_h.mp4", destino / "_v.mp4"
    enc_h, enc_v = codificador(sin_h, ANCHO, ALTO), codificador(sin_v, 1080, 1920)
    tam, leido, crudo = ANCHO * ALTO * 3, -1, b""
    planos = [e for e in ev if e["tipo"] == "plano"]
    cam, vel, puesto, nv = None, 0.0, None, 0
    for k, n in enumerate(fuente):
        while leido < n:
            sig = lector.stdout.read(tam)
            if len(sig) < tam:
                break
            crudo, leido = sig, leido + 1
        t = n / FPS
        cuadro = np.frombuffer(crudo, np.uint8).reshape(ALTO, ANCHO, 3).copy()
        cuadro[MARCA[1]:MARCA[3], MARCA[0]:MARCA[2]] = tapa
        h = cuadro.copy()
        for i, j, _, _, rh, _ in rot:
            if i <= k < j:
                op = min(1.0, (k - i + 1) / 9, (j - k) / 9)
                componer(h, rh, (ANCHO - rh.shape[1]) // 2, 960 - rh.shape[0] // 2 + int((1 - op) * 12), op)
        enc_h.stdin.write(h.tobytes())

        plano = None
        for e in planos:
            if e["t"] > t + 0.25:
                break
            plano = e
        meta = plano["x"] + plano["w"] / 2
        if cam is None or (plano.get("ya") and plano is not puesto):
            cam, vel = meta, 0.0
        puesto = plano
        for _ in range(vertical[k]):
            vel += (30.0 * (meta - cam) - 2 * np.sqrt(30.0) * vel) / FPS
            cam += vel / FPS
            # recorte con parte fraccionaria: el movimiento lento no tiembla
            x0 = min(max(cam - 270, 0), ANCHO - 540)
            v = np.asarray(Image.fromarray(cuadro).resize((1080, 1920), Image.LANCZOS, box=(x0, CY - 480, x0 + 540, CY + 480))).copy()
            for _, _, i, j, _, rv in rot:
                if i <= nv < j:
                    op = min(1.0, (nv - i + 1) / 9, (j - nv) / 9)
                    componer(v, rv, (1080 - rv.shape[1]) // 2, 1705 - rv.shape[0] // 2 + int((1 - op) * 12), op)
            enc_v.stdin.write(v.tobytes())
            nv += 1
    lector.kill()
    for e in (enc_h, enc_v):
        e.stdin.close()
        e.wait()

    for sin, nombre, cuadros in ((sin_v, "vertical.mp4", n_v), (sin_h, "horizontal.mp4", n_h)):
        dura = cuadros / FPS + QUIETO
        orden = ["ffmpeg", "-loglevel", "error", "-y", "-i", str(sin)]
        if tema:
            musica(tema, dura, destino / "_m.wav")
            orden += ["-i", str(destino / "_m.wav"), "-c:a", "aac", "-b:a", "192k", "-shortest"]
        subprocess.run([*orden, "-c:v", "copy", "-movflags", "+faststart", str(destino / nombre)], check=True)
        sin.unlink()
        print(f"{nombre}: {dura:.1f} s")
    (destino / "_m.wav").unlink(missing_ok=True)


if __name__ == "__main__":
    main()
