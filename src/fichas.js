import { API } from "@/api";

export const pedirFicha = (campana, accion, datos = {}) =>
  fetch(`${API}/fichas/fichas.php${accion ? "" : `?campana=${campana}`}`, accion && {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ campana, accion, ...datos }),
  })
    .then((r) => r.json())
    .then((r) => {
      if (r.error) throw new Error(r.error);
      return r;
    });

// Los PDF se arman en el navegador con lo que está guardado en este momento, y se suben ya hechos
export const aprobarFicha = async (campana, idioma) => {
  const fichas = await pedirFicha(campana);
  const original = fichas.find((f) => f.original);
  const copia = fichas.find((f) => !f.original && f.idioma === idioma);
  if (!original || !copia) throw new Error("Esa ficha ya no existe");
  const { crearPdf } = await import("@/pdfFicha");
  const datos = new FormData();
  datos.append("accion", "aprobar");
  datos.append("campana", campana);
  datos.append("idioma", idioma);
  datos.append("copia", await crearPdf(traducida(original.datos, copia.datos), idioma), "copia.pdf");
  // la original se aprueba con la primera copia
  if (!original.aprobada_el) datos.append("original", await crearPdf(original.datos, original.idioma), "original.pdf");
  const r = await fetch(`${API}/fichas/fichas.php`, { method: "POST", body: datos }).then((r) => r.json());
  if (r.error) throw new Error(r.error);
};

// Qué parte de la foto queda a la vista cuando no entra entera, en porcentaje
export const focoDe = (datos) => datos.foco || { x: 50, y: 30 };

export const urlFoto = (foto) => (foto ? `${API}/fichas/fotos/${foto}` : "");

// La foto se achica aquí, antes de subirla: así pesa poco y el servidor no necesita nada especial
export const subirFoto = async (campana, archivo) => {
  const imagen = await createImageBitmap(archivo).catch(() => {
    throw new Error("Esa foto no se puede abrir. Prueba con una en JPG o PNG");
  });
  const escala = Math.min(1, 1800 / Math.max(imagen.width, imagen.height));
  const lienzo = document.createElement("canvas");
  lienzo.width = Math.round(imagen.width * escala);
  lienzo.height = Math.round(imagen.height * escala);
  lienzo.getContext("2d").drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
  const jpg = await new Promise((listo) => lienzo.toBlob(listo, "image/jpeg", 0.86));

  const datos = new FormData();
  datos.append("accion", "foto");
  datos.append("campana", campana);
  datos.append("foto", jpg, "foto.jpg");
  const r = await fetch(`${API}/fichas/fichas.php`, { method: "POST", body: datos }).then((r) => r.json());
  if (r.error) throw new Error(r.error);
  return r.foto;
};

export const redes = {
  instagram: { nombre: "Instagram", icono: "bi-instagram" },
  youtube: { nombre: "YouTube", icono: "bi-youtube" },
  spotify: { nombre: "Spotify", icono: "bi-spotify" },
  bandcamp: { nombre: "Bandcamp", icono: "bi-music-note-beamed" },
  facebook: { nombre: "Facebook", icono: "bi-facebook" },
  web: { nombre: "Web", icono: "bi-globe2" },
};

const partes = (valor) => {
  try {
    return new URL(/^https?:\/\//i.test(valor) ? valor : `https://${valor}`);
  } catch {
    return null;
  }
};

const sitios = {
  instagram: "https://www.instagram.com/",
  facebook: "https://www.facebook.com/",
  youtube: "https://www.youtube.com/@",
};

// De lo que se pegó en el formulario saca el enlace y el nombre corto que se lee en la ficha
export const leerRed = (red, valor, grupo) => {
  const texto = valor.trim();
  // un usuario suelto: solo hay enlace si con él basta para llegar
  if (!/[\w-]\.[a-z]{2,}/i.test(texto) || /\s/.test(texto)) {
    const usuario = /^@?[\w.-]+$/.test(texto) ? texto.replace(/^@/, "") : "";
    const enlace = usuario && sitios[red] && (red !== "youtube" || texto.startsWith("@")) ? sitios[red] + usuario : "";
    return { nombre: texto, enlace };
  }
  const u = partes(texto);
  if (!u || !/^https?:$/.test(u.protocol)) return { nombre: texto, enlace: "" };
  // lo que va después de ? solo sirve para rastrear quién compartió, salvo en estos perfiles
  if (red !== "web" && !u.pathname.includes("profile.php")) u.search = "";
  const sitio = u.hostname.replace(/^(www|m)\./, "");
  const camino = decodeURI(u.pathname).split("/").filter(Boolean);
  let nombre = grupo;
  if (red === "web") nombre = sitio;
  else if (red === "bandcamp") nombre = sitio.replace(/\.bandcamp\.com$/, "");
  else if (red === "instagram" && camino[0]) nombre = `@${camino[0].replace(/^@/, "")}`;
  else if (red === "youtube" && camino[0]?.startsWith("@")) nombre = camino[0];
  else if (red === "facebook" && camino.length === 1 && camino[0] !== "profile.php") nombre = camino[0];
  return { nombre, enlace: u.href };
};

export const fichaVacia = () => ({
  foto: "",
  nombre: "",
  estilo: "",
  grupo: "",
  musicos: [{ nombre: "", instrumento: "", bio: "" }],
  festivales: "",
  prensa: [],
  contacto: { nombre: "", correo: "", telefono: "" },
  redes: Object.fromEntries(Object.keys(redes).map((r) => [r, ""])),
});

// los títulos son fijos: no gastan IA y siempre salen igual
export const titulos = {
  esp: { grupo: "El grupo", musicos: "Los músicos", festivales: "Festivales y escenarios", prensa: "Prensa", contacto: "Contacto", web: "Web" },
  fr: { grupo: "Le groupe", musicos: "Les musiciens", festivales: "Festivals et scènes", prensa: "Presse", contacto: "Contact", web: "Site web" },
  en: { grupo: "The band", musicos: "The musicians", festivales: "Festivals and venues", prensa: "Press", contacto: "Contact", web: "Website" },
  ru: { grupo: "О группе", musicos: "Музыканты", festivales: "Фестивали и сцены", prensa: "Пресса", contacto: "Контакт", web: "Сайт" },
  uk: { grupo: "Про гурт", musicos: "Музиканти", festivales: "Фестивалі та сцени", prensa: "Преса", contacto: "Контакт", web: "Сайт" },
  ko: { grupo: "그룹 소개", musicos: "멤버", festivales: "페스티벌과 공연장", prensa: "언론 평", contacto: "연락처", web: "웹사이트" },
  jp: { grupo: "グループについて", musicos: "メンバー", festivales: "フェスティバル・会場", prensa: "メディア評", contacto: "お問い合わせ", web: "ウェブサイト" },
};

// código del idioma para el navegador
export const codigoWeb = (idioma) => ({ esp: "es", jp: "ja" })[idioma] || idioma;

// textos que se traducen, en el orden en que se leen y sin repetir
export const textosDe = (d) =>
  [
    d.estilo,
    d.grupo,
    d.festivales,
    ...d.prensa.flatMap((p) => [p.frase, p.medio]),
    ...d.musicos.flatMap((m) => [m.instrumento, m.bio]),
  ].filter((t, i, todos) => t && todos.indexOf(t) === i);

export const traducida = (d, textos) => {
  const t = (texto) => textos?.[texto] || texto;
  return {
    ...d,
    estilo: t(d.estilo),
    grupo: t(d.grupo),
    festivales: t(d.festivales),
    musicos: d.musicos.map((m) => ({ ...m, instrumento: t(m.instrumento), bio: t(m.bio) })),
    prensa: d.prensa.map((p) => ({ frase: t(p.frase), medio: t(p.medio) })),
  };
};
