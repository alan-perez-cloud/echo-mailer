// Convierte la hoja de la ficha en PDF dentro del navegador: el servidor solo guarda el archivo.
// Lee la hoja ya armada y dibuja cada letra donde el navegador la puso, con texto de verdad.
import { createApp } from "vue";
import { API } from "@/api";
import { focoDe } from "@/fichas";
import FichaHoja from "@/components/fichas/FichaHoja.vue";

const ANCHO = 794;
const ALTO = 1123;
const A4 = [595.28, 841.89];
const NITIDEZ = 2.3; // la foto se guarda a 1800 px, que es este ancho

const LETRAS = "https://cdn.jsdelivr.net/npm/@fontsource/";
const PAQUETES = {
  "Golos Text": "golos-text@5.3.1",
  Unbounded: "unbounded@5.3.1",
  "Noto Sans JP": "noto-sans-jp@5.3.2",
  "Noto Sans KR": "noto-sans-kr@5.3.2",
};

const guardados = new Map();
const bajar = (url, como) => {
  if (!guardados.has(url)) {
    const pedido = fetch(url).then((r) => (r.ok ? r[como]() : Promise.reject(new Error(url))));
    pedido.catch(() => guardados.delete(url));
    guardados.set(url, pedido);
  }
  return guardados.get(url).catch(() => {
    throw new Error("No se pudieron bajar las letras para el PDF. Revisa tu conexión y vuelve a intentarlo");
  });
};

// Cada letra viene en varios archivos, y cada uno trae solo algunos caracteres
const partesDe = async (familia, peso) => {
  const base = `${LETRAS}${PAQUETES[familia]}/`;
  const css = await bajar(`${base}${peso}.css`, "text");
  return css
    .split("@font-face")
    .slice(1)
    .map((b) => ({
      url: base + b.match(/url\(\.\/([^)]+\.woff)\)/)[1],
      rangos: b
        .match(/unicode-range:\s*([^;]+)/)[1]
        .split(",")
        .map((r) => r.trim().slice(2).split("-").map((n) => parseInt(n, 16))),
    }));
};

// Abre la hoja fuera de la vista, a tamaño real
const conHoja = async (datos, idioma, tarea) => {
  const lugar = document.createElement("div");
  lugar.style.cssText = `position:fixed;left:-3000px;top:0;width:${ANCHO}px;visibility:hidden`;
  lugar.setAttribute("aria-hidden", "true");
  document.getElementById("app").append(lugar);
  let cabe = false;
  const app = createApp(FichaHoja, { datos, idioma, onAjuste: (a) => (cabe = a.cabe) });
  try {
    app.mount(lugar);
    const hoja = lugar.querySelector(".hoja");
    // hasta que lleguen las letras y la hoja termine de acomodarse
    let antes = "";
    for (let i = 0, iguales = 0; i < 60 && iguales < 3; i++) {
      await document.fonts.ready;
      await new Promise((r) => setTimeout(r, 120));
      const ahora = `${document.fonts.status}${hoja.style.cssText}${hoja.querySelector("header").offsetHeight}${hoja.querySelector("main").scrollHeight}`;
      iguales = ahora === antes && document.fonts.status === "loaded" ? iguales + 1 : 0;
      antes = ahora;
    }
    if (!cabe) throw new Error("Hay demasiado texto para una página. Acorta alguno");
    return await tarea(hoja);
  } finally {
    app.unmount();
    lugar.remove();
  }
};

// Portada: color, foto y sombra en una sola imagen, con las mismas medidas del diseño
const pintarPortada = async (datos, alto) => {
  const lienzo = document.createElement("canvas");
  lienzo.width = Math.round(ANCHO * NITIDEZ);
  lienzo.height = Math.round(alto * NITIDEZ);
  const l = lienzo.getContext("2d");
  l.scale(lienzo.width / ANCHO, lienzo.height / alto);
  if (datos.foto) {
    const r = await fetch(`${API}/fichas/fichas.php?foto=${encodeURIComponent(datos.foto)}`);
    if (!r.ok) throw new Error("No se pudo cargar la foto de la ficha");
    const foto = await createImageBitmap(await r.blob());
    const e = Math.max(ANCHO / foto.width, alto / foto.height);
    l.imageSmoothingQuality = "high";
    const { x, y } = focoDe(datos);
    l.drawImage(foto, ((ANCHO - foto.width * e) * x) / 100, ((alto - foto.height * e) * y) / 100, foto.width * e, foto.height * e);
  } else {
    const a = (105 * Math.PI) / 180;
    const largo = (Math.abs(ANCHO * Math.sin(a)) + Math.abs(alto * Math.cos(a))) / 2;
    const [x, y] = [Math.sin(a) * largo, -Math.cos(a) * largo];
    const color = l.createLinearGradient(ANCHO / 2 - x, alto / 2 - y, ANCHO / 2 + x, alto / 2 + y);
    color.addColorStop(0, "#1d3444");
    color.addColorStop(0.46, "#2f5c6b");
    color.addColorStop(1, "#b8502a");
    l.fillStyle = color;
    l.fillRect(0, 0, ANCHO, alto);
  }
  const sombra = l.createLinearGradient(0, alto, 0, alto - 210);
  sombra.addColorStop(0, "rgb(20, 32, 43)");
  sombra.addColorStop(0.12, "rgb(20, 32, 43)");
  sombra.addColorStop(1, "rgba(20, 32, 43, 0)");
  l.fillStyle = sombra;
  l.fillRect(0, alto - 210, ANCHO, 210);
  const jpg = await new Promise((listo) => lienzo.toBlob(listo, "image/jpeg", 0.88));
  return jpg.arrayBuffer();
};

// Todas las letras de la hoja, por renglones, con el lugar exacto de cada una
const renglonesDe = (hoja) => {
  const origen = hoja.getBoundingClientRect();
  const medidor = document.createElement("canvas").getContext("2d");
  const separar = new Intl.Segmenter(undefined, { granularity: "grapheme" });
  const renglones = [];
  const nodos = document.createTreeWalker(hoja, NodeFilter.SHOW_TEXT);
  while (nodos.nextNode()) {
    const nodo = nodos.currentNode;
    if (!nodo.data.trim()) continue;
    const estilo = getComputedStyle(nodo.parentElement);
    medidor.font = `${estilo.fontWeight} ${estilo.fontSize} ${estilo.fontFamily}`;
    const sube = Math.round(medidor.measureText("x").fontBoundingBoxAscent);
    let renglon = null;
    for (const { segment, index } of separar.segment(nodo.data)) {
      const rango = document.createRange();
      rango.setStart(nodo, index);
      rango.setEnd(nodo, index + segment.length);
      const cajas = rango.getClientRects();
      const caja = cajas[cajas.length - 1];
      if (!caja || !caja.width || /^[\r\n]/.test(segment)) continue;
      const y = caja.top - origen.top + sube;
      const x = caja.left - origen.left;
      if (!renglon || Math.abs(renglon.y - y) > 3) {
        renglon = {
          y,
          px: parseFloat(estilo.fontSize),
          peso: estilo.fontWeight,
          familias: estilo.fontFamily.split(",").map((f) => f.trim().replace(/["']/g, "")),
          letra: medidor.font,
          color: estilo.color,
          signos: [],
        };
        renglones.push(renglon);
      }
      renglon.signos.push({ texto: segment.replace(/\s/g, " "), x, ancho: caja.width });
    }
  }
  return renglones;
};

const crear = async (datos, idioma, hoja) => {
  const [pdf, { default: fontkit }] = await Promise.all([import("pdf-lib"), import("@pdf-lib/fontkit")]);
  const { PDFDocument, PDFNumber, PDFOperator, PDFString, rgb } = pdf;
  const k = A4[0] / ANCHO;
  const ky = A4[1] / ALTO;
  const arriba = (y) => A4[1] - y * ky;
  const tinta = (css) => rgb(...css.match(/[\d.]+/g).slice(0, 3).map((n) => n / 255));
  const origen = hoja.getBoundingClientRect();
  const caja = (el) => {
    const r = el.getBoundingClientRect();
    return { x: r.left - origen.left, y: r.top - origen.top, w: r.width, h: r.height };
  };

  const doc = await PDFDocument.create();
  doc.registerFontkit(fontkit);
  doc.setTitle(datos.nombre, { showInWindowTitleBar: true });
  doc.setLanguage(hoja.lang);
  doc.setCreator("Echo Mailer");
  const pagina = doc.addPage(A4);
  const fondo = (el) => {
    const c = caja(el);
    pagina.drawRectangle({ x: c.x * k, y: arriba(c.y + c.h), width: c.w * k, height: c.h * ky, color: tinta(getComputedStyle(el).backgroundColor) });
  };

  fondo(hoja);
  const portada = caja(hoja.querySelector("header"));
  const imagen = await doc.embedJpg(await pintarPortada(datos, portada.h));
  pagina.drawImage(imagen, { x: 0, y: arriba(portada.h), width: A4[0], height: portada.h * ky });
  const pie = hoja.querySelector("footer");
  if (pie) fondo(pie);

  // qué archivo de letra trae cada signo
  const archivos = new Map();
  const incrustadas = new Map();
  const letraPara = async (renglon, signo) => {
    const puntos = [...signo.normalize("NFC")].map((c) => c.codePointAt(0));
    for (const familia of renglon.familias) {
      if (!PAQUETES[familia]) continue;
      const clave = `${familia} ${renglon.peso}`;
      if (!archivos.has(clave)) archivos.set(clave, await partesDe(familia, renglon.peso));
      const parte = archivos.get(clave).findLast((p) => puntos.every((c) => p.rangos.some(([a, b = a]) => c >= a && c <= b)));
      if (!parte) continue;
      if (!incrustadas.has(parte.url)) {
        const bytes = await bajar(parte.url, "arrayBuffer");
        incrustadas.set(parte.url, { signos: new Set(fontkit.create(new Uint8Array(bytes)).characterSet), letra: await doc.embedFont(bytes, { subset: true }) });
      }
      const f = incrustadas.get(parte.url);
      if (puntos.every((c) => f.signos.has(c))) return f.letra;
    }
    return null;
  };

  // un signo que ninguna de las letras trae (por ejemplo ♭) se dibuja como imagen
  const comoImagen = async (renglon, s) => {
    const nitidez = 5;
    const lienzo = document.createElement("canvas");
    const alto = renglon.px * 1.6;
    lienzo.width = Math.ceil((s.ancho + 4) * nitidez);
    lienzo.height = Math.ceil(alto * nitidez);
    const l = lienzo.getContext("2d");
    l.scale(nitidez, nitidez);
    l.font = renglon.letra;
    l.fillStyle = renglon.color;
    l.fillText(s.texto, 2, renglon.px * 1.2);
    const png = await doc.embedPng(lienzo.toDataURL("image/png"));
    pagina.drawImage(png, {
      x: (s.x - 2) * k,
      y: arriba(renglon.y - renglon.px * 1.2 + lienzo.height / nitidez),
      width: (lienzo.width / nitidez) * k,
      height: (lienzo.height / nitidez) * ky,
    });
  };

  const op = (nombre, ...datos) => pagina.pushOperators(PDFOperator.of(nombre, datos));
  const num = (n) => PDFNumber.of(Math.round(n * 1000) / 1000);
  const escribir = (renglon, letra, signos) => {
    const cuerpo = renglon.px * k;
    const lista = doc.context.obj([]);
    signos.forEach((s, i) => {
      lista.push(letra.encodeText(s.texto.normalize("NFC")));
      const sigue = signos[i + 1];
      // corrige el avance para que la siguiente caiga donde la puso el navegador
      if (sigue) {
        const sobra = letra.widthOfTextAtSize(s.texto.normalize("NFC"), cuerpo) - (sigue.x - s.x) * k;
        lista.push(num((sobra / cuerpo) * 1000));
      }
    });
    const { red, green, blue } = tinta(renglon.color);
    op("BT");
    op("rg", num(red), num(green), num(blue));
    op("Tf", pagina.node.newFontDictionary(letra.name, letra.ref), num(cuerpo));
    op("Tm", num(1), num(0), num(0), num(1), num(signos[0].x * k), num(arriba(renglon.y)));
    op("TJ", lista);
    op("ET");
  };

  for (const renglon of renglonesDe(hoja)) {
    let letra = null;
    let tramo = [];
    const cerrar = () => {
      if (tramo.length) escribir(renglon, letra, tramo);
      tramo = [];
    };
    for (const s of renglon.signos) {
      // el espacio sigue en la letra que venía, para no cortar el tramo
      const suya = s.texto === " " && letra ? letra : await letraPara(renglon, s.texto);
      if (!suya || suya !== letra) cerrar();
      letra = suya;
      if (suya) tramo.push(s);
      else await comoImagen(renglon, s);
    }
    cerrar();
  }

  for (const f of hoja.querySelectorAll(".flecha")) {
    const c = caja(f);
    const p = (x, y) => ({ x: (c.x + (x / 10) * c.w) * k, y: arriba(c.y + (y / 10) * c.h) });
    const trazo = { thickness: 0.15 * c.w * k, color: tinta(getComputedStyle(f).stroke) };
    pagina.drawLine({ start: p(2, 8), end: p(8, 2), ...trazo });
    pagina.drawLine({ start: p(3.2, 2), end: p(8.55, 2), ...trazo });
    pagina.drawLine({ start: p(8, 2), end: p(8, 6.8), ...trazo });
  }

  for (const a of hoja.querySelectorAll("a[href]")) {
    const c = caja(a);
    const nota = doc.context.obj({
      Type: "Annot",
      Subtype: "Link",
      Rect: [c.x * k, arriba(c.y + c.h), (c.x + c.w) * k, arriba(c.y)],
      Border: [0, 0, 0],
      F: 4,
      A: { Type: "Action", S: "URI", URI: PDFString.of(a.href) },
    });
    pagina.node.addAnnot(doc.context.register(nota));
  }
  return new Blob([await doc.save()], { type: "application/pdf" });
};

export const crearPdf = (datos, idioma) => conHoja(datos, idioma, (hoja) => crear(datos, idioma, hoja));
