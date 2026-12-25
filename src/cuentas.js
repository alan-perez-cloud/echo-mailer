import { API } from "@/api";
import dayjs from "dayjs";
import "dayjs/locale/es";

export const pedirCuentas = (datos) =>
  fetch(
    `${API}/enviador/cuentas.php`,
    datos && {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(datos),
    },
  )
    .then((r) => r.json())
    .then((r) => {
      if (r.error) throw new Error(r.error);
      return r;
    });

export const probarCuenta = (id) => pedirCuentas({ accion: "probar", id });

const cuando = (fecha) => {
  const f = dayjs(fecha).locale("es");
  if (f.isSame(dayjs(), "day")) return `hoy, ${f.format("HH:mm")}`;
  if (f.isSame(dayjs().subtract(1, "day"), "day")) return `ayer, ${f.format("HH:mm")}`;
  return f.format("D MMM, HH:mm");
};

// Texto y color de la última prueba de una cuenta
export const ultimaPrueba = (cuenta) => {
  if (!cuenta?.probada_el) return { clase: "", icono: "bi-dash-circle", texto: "Sin probar todavía" };
  const fecha = cuando(cuenta.probada_el);
  if (Number(cuenta.prueba_envio) && Number(cuenta.prueba_lectura)) {
    return { clase: "bien", icono: "bi-check-circle", texto: `Última prueba correcta: ${fecha}` };
  }
  const motivo = `Falló ${fecha}. ${cuenta.prueba_error || "Revisa la cuenta"}`;
  return { clase: "mal", icono: "bi-exclamation-circle", texto: motivo };
};
