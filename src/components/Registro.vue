<template>
  <div class="registro">
    <header>
      <h1>Registro</h1>
      <select v-model="campana" class="form-select" aria-label="Lanzamiento">
        <option value="">Todos los lanzamientos</option>
        <option v-for="c in campanas" :key="c.id" :value="c.id">{{ c.nombre_lanzamiento }}</option>
      </select>
      <div class="ver">
        <button type="button" :aria-pressed="!soloErrores" @click="soloErrores = false">Todo</button>
        <button type="button" :aria-pressed="soloErrores" @click="soloErrores = true">Errores</button>
      </div>
      <button type="button" class="recargar" aria-label="Actualizar" :disabled="cargando" @click="cargar()">
        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
      </button>
    </header>

    <ul v-if="filas.length">
      <li v-for="f in filas" :key="f.id" :class="f.resultado">
        <i class="bi" :class="iconos[f.resultado]" :aria-label="f.resultado"></i>
        <div class="que">
          <strong>{{ tareas[f.tarea] || f.tarea }}</strong>
          <span v-if="f.lanzamiento || f.medio">{{ [f.lanzamiento, f.medio].filter(Boolean).join(", ") }}</span>
        </div>
        <p>{{ leer(f) }}</p>
        <time :datetime="f.fecha">{{ hora(f.fecha) }}</time>
      </li>
    </ul>
    <p v-else-if="!cargando" class="nada" :class="{ aviso: fallo }">
      {{ fallo || (soloErrores ? "No hay errores." : "Todavía no hay nada anotado.") }}
    </p>
    <button v-if="hayMas" type="button" class="accion-secundaria mas" :disabled="cargando" @click="cargar(true)">
      Ver más
    </button>
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from "vue";
import dayjs from "dayjs";
import "dayjs/locale/es";
import { pedir } from "@/sesion";

const tareas = {
  envio: "Envío",
  imap: "Lectura del correo",
  clasificacion: "Clasificación",
  respuesta: "Respuesta",
  ficha: "Ficha técnica",
  archivo: "Archivos",
  acceso: "Acceso",
  sistema: "Sistema",
};
const iconos = { ok: "bi-check-circle", error: "bi-exclamation-circle-fill", ignorado: "bi-dash-circle" };

const campanas = ref([]);
const campana = ref("");
const soloErrores = ref(false);
const filas = ref([]);
const hayMas = ref(false);
const cargando = ref(false);
const fallo = ref("");

const hora = (fecha) => dayjs(fecha).locale("es").format("D MMM, HH:mm:ss");

// la clasificación se guarda en clave: aquí se dice en palabras
const leer = ({ tarea, resultado, detalle }) => {
  const m = tarea === "clasificacion" && resultado === "ok" && detalle?.match(/estado=(\d) audio=(\d) video=(\d) ficha=(\d)/);
  if (!m) return detalle;
  if (m[1] === "2") return "Requiere revisión";
  return `Pide ${["audio", "video", "ficha"].filter((_, i) => m[i + 2] === "1").join(", ")}`;
};

let pedido = 0;
const cargar = async (siguientes = false) => {
  const este = ++pedido;
  cargando.value = true;
  fallo.value = "";
  try {
    const r = await pedir(
      `registro/registro.php?${new URLSearchParams({
        campana: campana.value,
        ver: soloErrores.value ? "errores" : "",
        antes: siguientes ? filas.value.at(-1).id : "",
      })}`,
    );
    if (este !== pedido) return;
    filas.value = siguientes ? [...filas.value, ...r.filas] : r.filas;
    hayMas.value = r.hayMas;
  } catch (error) {
    if (este === pedido) fallo.value = error.message;
  } finally {
    if (este === pedido) cargando.value = false;
  }
};
watch([campana, soloErrores], () => cargar());
onMounted(() => {
  cargar();
  pedir("config/conex-campanas.php").then((r) => (campanas.value = r.reverse())).catch(() => {});
});
</script>

<style scoped>
.registro {
  padding: 0 12px 28px;
}

header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  margin: 6px 0 18px;
}

h1 {
  flex: 1;
  margin: 0;
}

header select {
  width: auto;
  max-width: 280px;
}

.ver {
  display: flex;
  gap: 6px;
}

.ver button,
.recargar {
  min-height: 42px;
  padding: 0 18px;
  border: 1px solid var(--borde);
  border-radius: 999px;
  background: transparent;
  color: var(--texto);
}

.ver button[aria-pressed="true"] {
  border-color: var(--activo);
  background: var(--activo);
  color: var(--sobre-activo);
}

.recargar {
  width: 42px;
  padding: 0;
}

.recargar i {
  color: var(--oro-claro);
}

ul {
  margin: 0;
  padding: 0;
  border: 1px solid var(--linea);
  border-radius: 18px;
  background: var(--panel);
  box-shadow: var(--sombra);
  list-style: none;
}

li {
  display: grid;
  grid-template-columns: 22px minmax(150px, 250px) minmax(0, 1fr) auto;
  align-items: start;
  gap: 14px;
  padding: 13px 20px;
  border-bottom: 1px solid var(--linea);
}

li:last-child {
  border-bottom: 0;
}

li > i {
  color: var(--verde-claro);
}

li.ignorado > i,
.que span,
time {
  color: var(--texto-suave);
}

li.error > i,
li.error p {
  color: var(--rojo-claro);
}

.que strong,
.que span {
  display: block;
}

li p {
  margin: 0;
  overflow-wrap: anywhere;
}

time {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.nada {
  padding: 48px 0;
  text-align: center;
  color: var(--texto-suave);
}

.mas {
  display: flex;
  margin: 18px auto 0;
}

@media (max-width: 767px) {
  .registro {
    padding: 0 4px 90px;
  }

  h1 {
    flex: 1 0 100%;
  }

  header select {
    flex: 1 0 100%;
    max-width: none;
  }

  .ver {
    flex: 1;
  }

  li {
    grid-template-columns: 22px minmax(0, 1fr) auto;
    gap: 4px 12px;
    padding: 13px 16px;
  }

  li p {
    grid-column: 2 / -1;
    grid-row: 2;
  }
}
</style>
