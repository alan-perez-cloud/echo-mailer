import { API } from "@/api";

const CLAVE = "echo-sesion";

// la ficha que se vuelve PDF la abre el servidor, con una llave propia al final de la dirección
let llave = location.pathname.startsWith("/ficha-pdf/") ? location.hash.slice(1) : "";
if (!llave) {
  try {
    llave = localStorage.getItem(CLAVE) || "";
  } catch {
    // sin permiso para guardar, la sesión dura lo que la pestaña
  }
}

export const haySesion = () => !!llave;

export const guardarSesion = (nueva) => {
  llave = nueva;
  try {
    if (nueva) localStorage.setItem(CLAVE, nueva);
    else localStorage.removeItem(CLAVE);
  } catch {
    // sigue en memoria
  }
};

export const pedir = async (ruta, datos) => {
  const r = await fetch(
    `${API}/${ruta}`,
    datos && {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(datos),
    },
  ).catch(() => {
    throw new Error("No hay conexión con el servidor");
  });
  const cuerpo = await r.json().catch(() => ({ error: "El servidor no respondió bien" }));
  if (cuerpo.error) throw new Error(cuerpo.error);
  return cuerpo;
};

// Todo lo que se pide a la API lleva la llave. Si ya no vale, se vuelve a la entrada.
export const protegerPanel = (router) => {
  const original = window.fetch.bind(window);
  window.fetch = async (direccion, opciones = {}) => {
    if (!String(direccion).startsWith(API)) return original(direccion, opciones);
    const cabeceras = new Headers(opciones.headers);
    if (llave) cabeceras.set("Authorization", `Bearer ${llave}`);
    const r = await original(direccion, { ...opciones, headers: cabeceras });
    if (r.status === 401 && router.currentRoute.value.name !== "login") {
      guardarSesion("");
      router.replace({ name: "login", query: { vuelve: router.currentRoute.value.fullPath } });
    }
    return r;
  };

  router.beforeEach((a) => {
    if (a.name !== "login" && !haySesion()) return { name: "login", query: { vuelve: a.fullPath } };
    if (a.name === "login" && haySesion()) return "/";
  });
};
