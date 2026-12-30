<template>
  <div class="archivos">
    <section class="lista-archivos">
      <div class="lanzamiento">
        <div class="elegir">
          <label for="lanzamiento">Lanzamiento</label>
          <select id="lanzamiento" v-model="idSeleccionado" class="form-select">
            <option value="" disabled>Elige un lanzamiento</option>
            <option v-for="c in campanasAbiertas" :key="c.id" :value="c.id">
              {{ c.nombre_lanzamiento }}
            </option>
          </select>
          <p v-if="campana">
            {{ campana.artista }}, {{ campana.tipo_de_lanzamiento }} de
            {{ campana.music_genre }}
          </p>
        </div>

        <button
          type="button"
          class="accion-secundaria"
          :disabled="!campana"
          @click="router.push(`/ficha/${campana.id}`)"
        >
          <i class="bi bi-file-earmark-plus" aria-hidden="true"></i> Nueva ficha
        </button>
        <button
          type="button"
          class="accion-principal"
          :disabled="!campana"
          @click="abrir()"
        >
          <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> Agregar archivo
        </button>
      </div>

      <ul v-if="archivosFiltrados.length">
        <li v-for="a in archivosFiltrados" :key="a.id">
          <img
            v-if="miniaturas[a.id]"
            class="miniatura"
            :src="miniaturas[a.id]"
            alt=""
            @error="sinMiniatura.push(a.id)"
          />
          <i v-else class="bi" :class="tipos[a.tipo].icono" aria-hidden="true"></i>
          <div class="datos">
            <strong>{{ tipos[a.tipo].nombre }}</strong>
            <span v-if="a.tipo === 'ficha'">
              <Bandera :idioma="a.idioma" /> {{ nombreIdioma(a.idioma) }}
            </span>
            <span v-else class="archivo-guardado">
              {{ nombreArchivo(a.url) }}<template v-if="duraciones[a.url]">, {{ reloj(duraciones[a.url]) }}</template>
            </span>
          </div>
          <a
            :href="a.url"
            target="_blank"
            rel="noopener"
            :aria-label="`Abrir ${nombreDe(a)}`"
            ><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i
          ></a>
          <button type="button" :aria-label="`Editar ${nombreDe(a)}`" @click="editar(a)">
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
          <button
            type="button"
            class="borrar"
            :aria-label="`Borrar ${nombreDe(a)}`"
            @click="abrirModalEliminar(a)"
          >
            <i class="bi bi-trash3" aria-hidden="true"></i>
          </button>
        </li>
      </ul>
      <p v-else class="sin-archivos">
        <i class="bi bi-folder2-open" aria-hidden="true"></i>
        {{
          campana
            ? "Este lanzamiento todavía no tiene archivos."
            : "Elige un lanzamiento para ver sus archivos."
        }}
      </p>
    </section>

    <!-- en computador se abre al lado; en celular ocupa la pantalla -->
    <form v-if="formularioAbierto" class="formulario" :class="{ subiendo }" @submit.prevent="guardar">
      <header class="barra-volver">
        <button type="button" aria-label="Volver" @click="cerrar">
          <i class="bi bi-arrow-left" aria-hidden="true"></i>
        </button>
        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> {{ titulo }}
      </header>

      <div class="campos">
        <h2>{{ titulo }}</h2>

        <div>
          <span class="rotulo">¿Qué es?</span>
          <div class="tipos">
            <button
              v-for="(t, clave) in tipos"
              :key="clave"
              type="button"
              :aria-pressed="tipo === clave"
              :disabled="subiendo"
              @click="elegirTipo(clave)"
            >
              <i class="bi" :class="t.icono" aria-hidden="true"></i>
              {{ t.corto }}
            </button>
          </div>
        </div>

        <div v-if="tipo === 'ficha'">
          <span class="rotulo">Idioma de la ficha</span>
          <div class="idiomas">
            <button
              v-for="i in listaIdiomas"
              :key="i.codigo"
              type="button"
              :aria-pressed="idioma === i.codigo"
              :disabled="subiendo"
              @click="idioma = i.codigo"
            >
              <Bandera :idioma="i.codigo" />
              <span>{{ i.nombre }}</span>
              <i
                v-if="existente('ficha', i.codigo)"
                class="bi bi-check-circle-fill"
                aria-label="Ya tiene ficha"
              ></i>
            </button>
          </div>
        </div>

        <div v-if="guardado">
          <span class="rotulo">Guardado ahora</span>
          <div class="elegido">
            <VistaArchivo
              :tipo="guardado.tipo"
              :url="guardado.url"
              :nombre="nombreArchivo(guardado.url)"
              :imagen="miniaturas[guardado.id]"
              :directo="esDirecto(guardado.url)"
            />
          </div>
        </div>

        <div v-if="tipo">
          <span class="rotulo">{{ guardado ? "Reemplazar por" : formatos[tipo].rotulo }}</span>
          <div v-if="archivo" class="elegido">
            <div class="fila">
              <VistaArchivo
                class="nueva"
                :tipo="tipo"
                :url="local"
                :nombre="archivo.name"
                :detalle="subiendo && hecho ? avance(hecho, archivo.size, inicio) : peso(archivo.size)"
                :imagen="vistaPrevia"
                directo
              />
              <button type="button" :aria-label="subiendo ? 'Cancelar subida' : 'Quitar archivo'" @click="quitarArchivo">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
              </button>
            </div>
            <template v-if="subiendo">
              <div class="barra" role="progressbar" :aria-valuenow="porcentaje" aria-valuemin="0" aria-valuemax="100">
                <div :style="{ width: `${porcentaje}%` }"></div>
              </div>
              <span class="porciento">{{ porcentaje }} %</span>
            </template>
          </div>
          <label
            v-else
            class="soltar"
            :class="{ encima }"
            @dragover.prevent="encima = true"
            @dragleave="encima = false"
            @drop.prevent="elegirArchivo($event.dataTransfer.files[0])"
          >
            <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
            <strong>{{ formatos[tipo].elegir }}</strong>
            <span>{{ formatos[tipo].tipos }}</span>
            <input
              type="file"
              :accept="formatos[tipo].acepta.join()"
              @change="elegirArchivo($event.target.files[0])"
            />
          </label>
          <p v-if="subiendo" class="nota">
            <i class="bi bi-info-circle" aria-hidden="true"></i> No cierres la página hasta que termine de subir.
          </p>
          <p v-if="falloArchivo" class="nota aviso" role="alert">{{ falloArchivo }}</p>
        </div>

        <div v-if="tipo && !archivo">
          <label class="o-enlace" for="enlace">o usa un enlace</label>
          <div class="enlace">
            <i class="bi bi-link-45deg" aria-hidden="true"></i>
            <input
              id="enlace"
              v-model.trim="url"
              type="url"
              class="form-control"
              placeholder="Pega aquí el enlace"
            />
          </div>
        </div>
      </div>

      <footer>
        <button type="button" class="accion-secundaria" @click="cerrar">
          Cancelar
        </button>
        <button
          type="submit"
          class="accion-principal"
          :disabled="guardando || subiendo || !completo"
        >
          <i class="bi bi-check-lg" aria-hidden="true"></i> {{ subiendo ? "Subiendo..." : "Guardar" }}
        </button>
      </footer>
    </form>

    <!-- modal confirmar eliminar -->
    <div
      id="modalConfirmarEliminar"
      class="modal fade"
      tabindex="-1"
      aria-hidden="true"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark">
          <div class="modal-header">
            <h5 class="modal-title">Borrar archivo</h5>
            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
              aria-label="Cerrar"
            ></button>
          </div>
          <div class="modal-body">
            ¿Borrar {{ porBorrar ? nombreDe(porBorrar) : "" }} de este
            lanzamiento?
          </div>
          <div class="modal-footer">
            <button type="button" class="accion-secundaria" data-bs-dismiss="modal">
              Cancelar
            </button>
            <button type="button" class="accion-borrar" @click="confirmarEliminacion">
              <i class="bi bi-trash3" aria-hidden="true"></i> Borrar
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- container toasts -->
    <div class="toast-container position-fixed top-0 end-0 p-3">
      <div
        id="successToast"
        class="toast"
        role="alert"
        aria-live="assertive"
        aria-atomic="true"
      >
        <div class="toast-header">
          <i class="bi bi-check-circle-fill text-success me-2"></i>
          <strong class="me-auto">Éxito</strong>
          <small class="text-body-secondary">Ahora</small>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="toast"
            aria-label="Close"
          ></button>
        </div>
        <div class="toast-body" id="toastMessage">
          <!-- mensaje -->
        </div>
      </div>
    </div>

    <!-- toasts de errores -->
    <div
      class="toast-container position-fixed top-0 end-0 p-3"
      style="z-index: 1060"
    >
      <div
        id="errorToast"
        class="toast"
        role="alert"
        aria-live="assertive"
        aria-atomic="true"
      >
        <div class="toast-header">
          <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
          <strong class="me-auto">Error</strong>
          <small class="text-body-secondary">Ahora</small>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="toast"
            aria-label="Close"
          ></button>
        </div>
        <div class="toast-body" id="errorToastMessage">
          <!-- mensaje de error -->
        </div>
      </div>
    </div>

    <!-- fin de toast -->
  </div>
</template>

<script setup>
import { API } from "@/api";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import Bandera from "./Bandera.vue";
import VistaArchivo from "./VistaArchivo.vue";
import { listaIdiomas, nombreIdioma } from "@/idiomas";
import {
  avance,
  esDirecto,
  esNuestro,
  extension,
  formatos,
  medirDuracion,
  miniaturaDe,
  nombreArchivo,
  peso,
  reloj,
  sacarMiniatura,
  subir,
} from "@/subida";

const tipos = {
  audio: { nombre: "Audio", corto: "Audio", icono: "bi-music-note-beamed" },
  video: { nombre: "Video", corto: "Video", icono: "bi-camera-reels" },
  ficha: { nombre: "Ficha técnica", corto: "Ficha", icono: "bi-file-earmark-text" },
};
const nombreDe = (a) =>
  a.tipo === "ficha"
    ? `la ficha en ${nombreIdioma(a.idioma).toLowerCase()}`
    : `el ${a.tipo}`;

const lasCampanas = ref([]);
const losArchivos = ref([]);
const idSeleccionado = ref(useRoute().query.lanzamiento || "");

const campanasAbiertas = computed(() =>
  lasCampanas.value.filter((c) => c.activa !== "2"),
);
const campana = computed(() =>
  lasCampanas.value.find((c) => c.id === idSeleccionado.value),
);

const orden = ["audio", "video", "ficha"];
const archivosFiltrados = computed(() =>
  losArchivos.value
    .filter((a) => a["campaña_id"] == idSeleccionado.value)
    .sort((a, b) => orden.indexOf(a.tipo) - orden.indexOf(b.tipo)),
);

// si un video no tiene imagen, se queda con su ícono
const sinMiniatura = ref([]);
const miniaturas = computed(() =>
  Object.fromEntries(
    archivosFiltrados.value
      .filter((a) => a.tipo === "video" && !sinMiniatura.value.includes(a.id))
      .map((a) => [a.id, miniaturaDe(a.url)]),
  ),
);

const duraciones = ref({});
watch(archivosFiltrados, (lista) => {
  for (const { url } of lista) {
    if (url in duraciones.value || !esDirecto(url)) continue;
    duraciones.value[url] = 0;
    medirDuracion(url).then((d) => (duraciones.value[url] = d));
  }
});

const pedir = (ruta, datos) =>
  fetch(
    `${API}/${ruta}`,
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

const obtenerArchivos = () =>
  pedir("archivos/conex-archivos.php").then((r) => (losArchivos.value = r));

onMounted(() => {
  pedir("config/conex-campanas.php")
    .then((r) => (lasCampanas.value = r))
    .catch(() => mostrarToastError("No se pudieron cargar los lanzamientos"));
  obtenerArchivos().catch(() =>
    mostrarToastError("No se pudieron cargar los archivos"),
  );
});

/* agregar y editar: es un paso del historial, así el botón atrás lo cierra */
const route = useRoute();
const router = useRouter();
const formularioAbierto = computed(() => route.query.ver && campana.value);

const editando = ref(null);
const tipo = ref("");
const idioma = ref("");
const url = ref("");
const guardando = ref(false);

const titulo = computed(() =>
  editando.value ? "Editar archivo" : "Agregar archivo",
);

const abrir = (archivo = null) => {
  editando.value = archivo;
  tipo.value = archivo?.tipo || "";
  idioma.value = archivo?.idioma || "";
  // el enlace de lo que está guardado aquí no se toca a mano
  url.value = archivo && !esNuestro(archivo.url) ? archivo.url : "";
  if (!route.query.ver) router.push({ query: { ver: "archivo" } });
};
const cerrar = () => router.back();

// una ficha creada aquí se edita con sus datos, no con su enlace
const editar = (a) =>
  a.url.includes("/fichas/pdf/") ? router.push(`/ficha/${campana.value.id}/datos`) : abrir(a);

/* archivo elegido en este equipo */
const archivo = ref(null);
const miniatura = ref(null);
const local = ref("");
const vistaPrevia = ref("");
const encima = ref(false);
const falloArchivo = ref("");
const subiendo = ref(false);
const hecho = ref(0);
const inicio = ref(0);
const porcentaje = computed(() => (archivo.value ? Math.round((hecho.value / archivo.value.size) * 100) : 0));
let corte = null;

const quitarArchivo = () => {
  corte?.abort();
  URL.revokeObjectURL(vistaPrevia.value);
  URL.revokeObjectURL(local.value);
  archivo.value = null;
  local.value = "";
  miniatura.value = null;
  vistaPrevia.value = "";
  falloArchivo.value = "";
};
const elegirTipo = (t) => {
  if (t !== tipo.value) quitarArchivo();
  tipo.value = t;
};
const elegirArchivo = async (f) => {
  encima.value = false;
  if (!f) return;
  quitarArchivo();
  if (!formatos[tipo.value].acepta.includes(extension(f.name))) {
    falloArchivo.value = `Ese archivo no sirve aquí. Tiene que ser ${formatos[tipo.value].tipos}.`;
    return;
  }
  local.value = URL.createObjectURL(f);
  archivo.value = f;
  if (tipo.value !== "video") return;
  const imagen = await sacarMiniatura(f);
  if (!imagen || archivo.value !== f) return;
  miniatura.value = imagen;
  vistaPrevia.value = URL.createObjectURL(imagen);
};
// al salir del formulario no queda nada a medias
watch(formularioAbierto, (abierto) => abierto || quitarArchivo());
const avisarAlCerrar = (e) => subiendo.value && e.preventDefault();
window.addEventListener("beforeunload", avisarAlCerrar);
onBeforeUnmount(() => {
  quitarArchivo();
  window.removeEventListener("beforeunload", avisarAlCerrar);
});

const subirArchivo = async () => {
  corte = new AbortController();
  const { signal } = corte;
  subiendo.value = true;
  falloArchivo.value = "";
  hecho.value = 0;
  inicio.value = Date.now();
  const editado = editando.value;
  try {
    await subir({
      archivo: archivo.value,
      campana: campana.value.id,
      tipo: tipo.value,
      idioma: idioma.value,
      miniatura: miniatura.value,
      senal: signal,
      alAvanzar: (n) => (hecho.value = n),
    });
    // si al editar cambió de tipo o de idioma, el anterior sobra
    if (editado && (editado.tipo !== tipo.value || (tipo.value === "ficha" && editado.idioma !== idioma.value))) {
      await pedir("archivos/delete-archivo.php", { id: editado.id });
    }
    await obtenerArchivos();
    cerrar();
    mostrarToast("Archivo guardado ✓");
  } catch (error) {
    if (!signal.aborted) falloArchivo.value = error.message;
  } finally {
    subiendo.value = false;
  }
};

// un lanzamiento lleva un audio, un video y una ficha por idioma
const existente = (t, i) =>
  archivosFiltrados.value.find(
    (a) => a.tipo === t && (t !== "ficha" || a.idioma === i),
  );
const reemplaza = computed(() => {
  const otro = existente(tipo.value, idioma.value);
  return otro && otro.id !== editando.value?.id ? otro : null;
});
// lo que ya hay guardado de este tipo, para verlo antes de cambiarlo
const guardado = computed(() => existente(tipo.value, idioma.value));
// una ficha subida puede cambiar de idioma sin subirla otra vez
const mudada = computed(
  () => editando.value && esNuestro(editando.value.url) && tipo.value === "ficha" && editando.value.idioma !== idioma.value,
);
const completo = computed(
  () =>
    tipo.value &&
    (archivo.value || mudada.value || (url.value && url.value !== guardado.value?.url)) &&
    (tipo.value !== "ficha" || idioma.value),
);

const guardar = async () => {
  if (subiendo.value) return;
  if (archivo.value) return subirArchivo();
  guardando.value = true;
  const datos = {
    tipo: tipo.value,
    idioma: tipo.value === "ficha" ? idioma.value : null,
    url: url.value || editando.value.url,
  };
  const destino = reemplaza.value || editando.value;
  try {
    if (destino) {
      await pedir("archivos/update-archivo.php", { id: destino.id, ...datos });
      // al editar uno para que ocupe el lugar de otro, el editado sobra
      if (editando.value && destino.id !== editando.value.id) {
        await pedir("archivos/delete-archivo.php", { id: editando.value.id });
      }
    } else {
      await pedir("archivos/enviar-archivos.php", {
        campana_id: idSeleccionado.value,
        ...datos,
      });
    }
    await obtenerArchivos();
    cerrar();
    mostrarToast("Archivo guardado ✓");
  } catch {
    mostrarToastError("No se pudo guardar el archivo");
  } finally {
    guardando.value = false;
  }
};

/* borrar */
const porBorrar = ref(null);
const modalBorrar = () =>
  bootstrap.Modal.getOrCreateInstance(
    document.getElementById("modalConfirmarEliminar"),
  );

function abrirModalEliminar(archivo) {
  porBorrar.value = archivo;
  modalBorrar().show();
}

function confirmarEliminacion() {
  modalBorrar().hide();
  pedir("archivos/delete-archivo.php", { id: porBorrar.value.id })
    .then(obtenerArchivos)
    .then(() => mostrarToast("Archivo borrado ✓"))
    .catch(() => mostrarToastError("No se pudo borrar el archivo"));
}

/*  toasts */

function mostrarToast(mensaje) {
  // actualizar mensaje
  document.getElementById("toastMessage").textContent = mensaje;

  const toastElement = document.getElementById("successToast");
  const toast = new bootstrap.Toast(toastElement, {
    autohide: true,
    delay: 4000,
  });

  toast.show();
}

function mostrarToastError(mensaje) {
  // actualizar mensaje
  document.getElementById("errorToastMessage").textContent = mensaje;

  const toastElement = document.getElementById("errorToast");
  const toast = new bootstrap.Toast(toastElement, {
    autohide: true,
    delay: 5000,
  });

  toast.show();
}
</script>

<style scoped>
.archivos {
  display: flex;
  align-items: flex-start;
  gap: 20px;
}

.lista-archivos {
  flex: 1;
  min-width: 0;
}

.lanzamiento {
  display: flex;
  align-items: flex-end;
  gap: 20px;
  margin-bottom: 16px;
}

.elegir {
  flex: 1;
  min-width: 0;
}

.elegir label,
.elegir p {
  margin: 0;
  color: var(--medium-echo);
}

.elegir p {
  font-size: 1.05rem;
}

.elegir select {
  max-width: 460px;
  min-height: 50px;
  margin: 4px 0;
  font-size: 1.3rem;
  font-weight: 700;
}

.lista-archivos ul {
  margin: 0;
  padding: 0;
  border: 1px solid var(--linea-echo);
  border-radius: 12px;
  background: white;
  list-style: none;
  overflow: hidden;
}

.lista-archivos li {
  display: flex;
  align-items: center;
  min-height: 76px;
  padding: 0 10px 0 20px;
  border-bottom: 1px solid var(--linea-echo);
}

.lista-archivos li:last-child {
  border-bottom: 0;
}

.lista-archivos li > i {
  color: var(--dark-echo);
  font-size: 1.75rem;
}

.datos {
  flex: 1;
  min-width: 0;
  padding: 0 14px;
}

.datos strong {
  display: block;
  font-size: 1.2rem;
}

.datos span {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 1.05rem;
}

.lista-archivos li > a,
.lista-archivos li > button {
  display: grid;
  place-items: center;
  width: 52px;
  height: 48px;
  border: 0;
  border-radius: 8px;
  background: none;
  color: var(--dark-echo);
  font-size: 1.4rem;
}

.lista-archivos li > .borrar {
  color: var(--cta-echo);
}

.lista-archivos li > a:hover,
.lista-archivos li > button:hover {
  background: var(--fondo-echo);
}

.sin-archivos {
  padding: 48px 24px;
  color: var(--medium-echo);
  font-size: 1.1rem;
  text-align: center;
}

.sin-archivos i {
  display: block;
  margin-bottom: 8px;
  font-size: 2.4rem;
}

.formulario {
  display: flex;
  flex: 0 0 440px;
  flex-direction: column;
  border: 1px solid var(--linea-echo);
  border-radius: 12px;
  background: white;
  color: var(--tinta-echo);
  overflow: hidden;
}

.campos {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 20px;
}

.campos h2 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
}

.rotulo {
  display: block;
  margin-bottom: 8px;
  color: var(--tinta-echo);
  font-weight: 600;
}

.tipos {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.idiomas {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}

.tipos button,
.idiomas button {
  display: flex;
  align-items: center;
  border: 1.5px solid var(--linea-echo);
  border-radius: 12px;
  background: white;
  color: var(--tinta-echo);
  font-weight: 600;
}

.tipos button {
  flex-direction: column;
  justify-content: center;
  gap: 4px;
  min-height: 84px;
}

.tipos i {
  font-size: 1.6rem;
  line-height: 1;
}

.idiomas button {
  gap: 10px;
  min-height: 48px;
  padding: 0 12px;
  text-align: left;
}

.idiomas span {
  flex: 1;
}

.idiomas i {
  color: var(--confirm-echo);
}

.tipos button[aria-pressed="true"],
.idiomas button[aria-pressed="true"] {
  border-color: var(--dark-echo);
  background: var(--dark-echo);
  color: white;
}

.idiomas button[aria-pressed="true"] i {
  color: var(--accion-echo);
}

.miniatura {
  flex: none;
  width: 96px;
  aspect-ratio: 16 / 9;
  border-radius: 8px;
  background: #0b151e;
  object-fit: cover;
}

.soltar {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  width: 100%;
  min-height: 132px;
  border: 2px dashed var(--borde);
  border-radius: 14px;
  cursor: pointer;
}

.soltar:hover,
.soltar:focus-within,
.soltar.encima {
  border-color: var(--oro);
  background: var(--realce);
}

.soltar i {
  color: var(--oro-claro);
  font-size: 2.1rem;
  line-height: 1;
}

.soltar span {
  color: var(--texto-suave);
}

.soltar input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
}

.elegido {
  padding: 14px;
  border: 1px solid var(--borde);
  border-radius: 14px;
}

.nueva {
  flex: 1;
  min-width: 0;
}

.archivo-guardado {
  overflow-wrap: anywhere;
}

.elegido .fila {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.elegido .fila > button {
  flex: none;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 12px;
  background: none;
  color: var(--texto);
}

.elegido .fila > button:hover {
  background: var(--realce);
}

.barra {
  height: 8px;
  margin-top: 14px;
  border-radius: 99px;
  background: var(--realce);
  overflow: hidden;
}

.barra div {
  height: 100%;
  border-radius: 99px;
  background: var(--degradado);
  transition: width 0.4s;
}

.elegido .porciento {
  display: block;
  margin-top: 6px;
  color: var(--texto);
  font-weight: 600;
  text-align: right;
}

.o-enlace {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
}

.o-enlace::before,
.o-enlace::after {
  content: "";
  flex: 1;
  height: 1px;
  background: var(--linea);
}

.enlace {
  position: relative;
}

.enlace i {
  position: absolute;
  top: 50%;
  left: 14px;
  transform: translateY(-50%);
  color: var(--medium-echo);
  font-size: 1.2rem;
}

.enlace input {
  min-height: 50px;
  padding-left: 44px;
}

.nota {
  margin: 8px 0 0;
  color: var(--medium-echo);
}

.formulario footer {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 8px;
  padding: 12px 20px;
  border-top: 1px solid var(--linea-echo);
}

@media (min-width: 992px) {
  .archivos {
    padding: 0 12px;
  }

  .formulario {
    position: sticky;
    top: 72px;
    max-height: calc(100dvh - 110px);
  }

  .campos {
    overflow-y: auto;
  }
}

/* celular y tablet: el formulario ocupa toda la pantalla */
@media (max-width: 991px) {
  .formulario {
    position: fixed;
    inset: 0;
    z-index: 1040;
    height: 100dvh;
    border: 0;
    border-radius: 0;
  }

  .campos {
    flex: 1;
    min-height: 0;
    padding: 16px;
    overflow-y: auto;
  }

  .campos h2 {
    display: none;
  }

  .formulario footer {
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
  }
}

@media (max-width: 767px) {
  .archivos {
    margin-inline: -8px;
  }

  .lanzamiento {
    display: block;
    margin: 0;
    padding: 12px 16px 14px;
  }

  .elegir select {
    max-width: none;
  }

  /* a mano del pulgar, sobre el menú */
  .lanzamiento .accion-principal {
    position: fixed;
    right: 16px;
    bottom: calc(76px + env(safe-area-inset-bottom));
    z-index: 10;
    box-shadow: 0 4px 14px rgba(20, 33, 46, 0.3);
  }

  #app .lanzamiento .accion-secundaria {
    position: fixed;
    bottom: calc(76px + env(safe-area-inset-bottom));
    left: 16px;
    z-index: 10;
    background: #16293a !important;
  }

  .lista-archivos ul {
    margin-bottom: 72px;
    border-inline: 0;
    border-radius: 0;
  }

  .lista-archivos li {
    padding: 0 6px 0 16px;
  }

  .lista-archivos .miniatura {
    width: 64px;
  }

  .lista-archivos li > a,
  .lista-archivos li > button {
    width: 44px;
  }
}
</style>
