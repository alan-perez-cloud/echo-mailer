import { API } from "@/api";

export const formatos = {
  audio: { rotulo: "Archivo de audio", elegir: "Elegir audio", tipos: "WAV, FLAC o MP3", acepta: [".wav", ".flac", ".mp3"] },
  video: { rotulo: "Archivo de video", elegir: "Elegir video", tipos: "MP4 o MOV", acepta: [".mp4", ".mov"] },
  ficha: { rotulo: "Archivo de la ficha", elegir: "Elegir PDF", tipos: "PDF", acepta: [".pdf"] },
};

export const extension = (nombre) => (nombre.match(/\.[^.]+$/)?.[0] || "").toLowerCase();

const MB = 1024 * 1024;
const enMB = (bytes) => (bytes < 10 * MB ? (bytes / MB).toFixed(1).replace(".", ",") : Math.round(bytes / MB));
export const peso = (bytes) => `${enMB(bytes)} MB`;

export const avance = (hecho, total, desde) => {
  const segundos = ((Date.now() - desde) / hecho) * (total - hecho) / 1000;
  const minutos = Math.ceil(segundos / 60);
  const falta = segundos < 60 ? "falta menos de 1 minuto" : `faltan ${minutos} minutos`;
  return `${enMB(hecho)} de ${peso(total)}, ${falta}`;
};

// Un cuadro del video, para reconocerlo de un vistazo. Si el navegador no sabe leerlo, queda el ícono.
export const sacarMiniatura = (archivo) =>
  new Promise((listo) => {
    const video = document.createElement("video");
    const direccion = URL.createObjectURL(archivo);
    const terminar = (imagen = null) => {
      clearTimeout(reloj);
      video.removeAttribute("src");
      video.load();
      URL.revokeObjectURL(direccion);
      listo(imagen);
    };
    const reloj = setTimeout(terminar, 12000);
    video.muted = true;
    video.preload = "auto";
    video.onerror = () => terminar();
    // el primer cuadro suele ser negro
    video.onloadedmetadata = () => (video.currentTime = Math.min(video.duration * 0.2 || 0, 10));
    video.onseeked = () => {
      const lienzo = document.createElement("canvas");
      lienzo.width = 480;
      lienzo.height = Math.round((480 * video.videoHeight) / video.videoWidth) || 270;
      lienzo.getContext("2d").drawImage(video, 0, 0, lienzo.width, lienzo.height);
      lienzo.toBlob(terminar, "image/jpeg", 0.8);
    };
    video.src = direccion;
  });

// Miniatura de un video ya guardado: la nuestra, o la de YouTube si es un enlace
export const miniaturaDe = (url) => {
  if (url.includes("/archivos/subidos/")) return url.replace(/\.[^.]+$/, ".jpg");
  const id = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|live\/))([\w-]{11})/)?.[1];
  return id ? `https://i.ytimg.com/vi/${id}/mqdefault.jpg` : "";
};

export const reloj = (segundos) => {
  const s = Math.round(segundos || 0);
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, "0")}`;
};

// guardado en nuestro servidor, sea subido o creado aquí
export const esNuestro = (url) => /\/(archivos\/subidos|fichas\/pdf)\//.test(url);

// el enlace termina en un archivo que el navegador puede reproducir
export const esDirecto = (url) => /\.(wav|flac|mp3|mp4|mov)(\?|$)/i.test(url);

// cómo se reconoce en la lista: el nombre del archivo, o el sitio del enlace
export const nombreArchivo = (url) => {
  try {
    const u = new URL(url);
    return esNuestro(url) || esDirecto(url) ? decodeURIComponent(u.pathname.split("/").pop()) : u.hostname.replace(/^www\./, "");
  } catch {
    return url;
  }
};

export const medirDuracion = (url) =>
  new Promise((listo) => {
    const medio = document.createElement("video");
    medio.preload = "metadata";
    medio.onloadedmetadata = () => listo(medio.duration);
    medio.onerror = () => listo(0);
    medio.src = url;
  });

const PARTE = 4 * MB;

export const subir = async ({ archivo, campana, tipo, idioma, miniatura, senal, alAvanzar }) => {
  const subida = [...crypto.getRandomValues(new Uint8Array(12))].map((b) => b.toString(16).padStart(2, "0")).join("");
  const pedir = async (accion, datos, cuerpo) => {
    const lugar = new URLSearchParams({ accion, subida, campana, tipo, total: archivo.size, ...datos });
    const r = await fetch(`${API}/archivos/subir.php?${lugar}`, {
      method: "POST",
      body: cuerpo,
      signal: accion === "cancelar" ? undefined : senal,
      headers: cuerpo instanceof Blob ? { "Content-Type": "application/octet-stream" } : undefined,
    }).then((r) => r.json());
    if (r.error) throw Object.assign(new Error(r.error), { delServidor: true });
    return r;
  };

  try {
    for (let desde = 0; desde < archivo.size; ) {
      const trozo = archivo.slice(desde, desde + PARTE);
      for (let intento = 1; ; intento++) {
        try {
          desde = (await pedir("parte", { desde }, trozo)).recibido;
          break;
        } catch (error) {
          // un corte de internet no obliga a empezar de cero
          if (senal.aborted || error.delServidor || intento === 4) throw error;
          await new Promise((r) => setTimeout(r, 1500 * intento));
        }
      }
      alAvanzar(desde);
    }
    const datos = new FormData();
    if (miniatura) datos.append("miniatura", miniatura, "miniatura.jpg");
    return await pedir("listo", { idioma: idioma || "", extension: extension(archivo.name).slice(1) }, datos);
  } catch (error) {
    pedir("cancelar").catch(() => {});
    throw error;
  }
};
