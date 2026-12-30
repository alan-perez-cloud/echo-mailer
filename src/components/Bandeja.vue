<template>
  <div class="debug-toggle" @click="toggleDebugMenu">
    <i class="bi bi-gear-fill"></i>
  </div>

  <div class="menu-debug" :class="{ show: showDebugMenu }">
    <button class="btn" @click="cargarEmails" :disabled="!campaniaActiva">
      <i class="bi bi-download"></i> Cargar emails
    </button>

    <button class="btn" @click="iaUpdate()">
      <i class="bi bi-magic"></i> Análisis IA
    </button>
    <button class="btn" @click="responder()">
      <i class="bi bi-reply-all"></i> Responder todos
    </button>
    <button class="btn" @click="resetEstado()">
      <i class="bi bi-trash3"></i> Limpiar Estado
    </button>
  </div>

  <div class="bandeja">
    <!-- campaña, buscador, filtros y lista -->
    <section class="lista">
      <div class="cabecera">
        <div>
          <select
            class="form-select campana"
            aria-label="Campaña"
            :value="campaniaActiva ?? ''"
            @change="abrirBandeja($event.target.value)"
          >
            <option value="" disabled>Elige una campaña</option>
            <option
              v-for="c in campañasEnviadas.filter((x) => x.activa !== '2')"
              :key="c.id"
              :value="c.id"
            >
              {{ c.nombre_lanzamiento }}, {{ c.artista }}
            </option>
          </select>
          <small v-if="ultimaRevision">Revisada {{ ultimaRevision }}</small>
        </div>

        <div class="buscador">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input
            v-model="busqueda"
            type="search"
            class="form-control"
            aria-label="Buscar en la bandeja"
            placeholder="Buscar radio, asunto o texto"
          />
        </div>

        <div class="filtros-estado">
          <button
            v-for="f in filtros"
            :key="f.clave"
            type="button"
            :class="f.clave"
            :aria-pressed="filtroActivo === f.clave"
            @click="filtroActivo = f.clave"
          >
            <span><i aria-hidden="true" class="bi" :class="f.icono"></i> {{ f.total }}</span>
            {{ f.nombre }}
          </button>
        </div>
      </div>

      <LoadingEmails v-if="isLoadingEmails" />

      <div v-else class="mensajes">
        <button
          v-for="mensaje in mensajesFiltrados"
          :key="mensaje.id"
          type="button"
          class="card-message"
          :class="{ abierto: mensaje.id === mensajeSeleccionado?.id }"
          @click="abrirMensaje(mensaje)"
        >
          <span class="linea">
            <Bandera :idioma="mensaje.idioma" />
            <strong>{{ mensaje.nombre }}</strong>
            <small>{{ tiempoRelativo(mensaje.fecha) }}</small>
          </span>
          <span class="asunto">{{ mensaje.asunto }}</span>
          <span class="extracto">{{ mensaje.mensaje }}</span>
          <span class="estado" :class="estadoDe(mensaje).clase">
            <i aria-hidden="true" class="bi" :class="estadoDe(mensaje).icono"></i>
            {{ estadoDe(mensaje).nombre }}
          </span>
        </button>

        <p v-if="!mensajesFiltrados.length" class="vacio">
          <i class="bi bi-inbox" aria-hidden="true"></i>
          {{
            !campaniaActiva
              ? "Elige una campaña para ver los mensajes recibidos."
              : mensajesRecibidos.length
                ? "Ningún mensaje coincide."
                : "Todavía no hay respuestas en esta campaña."
          }}
        </p>
      </div>
    </section>

    <!-- en computador queda al lado; en celular ocupa la pantalla -->
    <MensajeBandeja
      v-if="mensajeSeleccionado && (esPC || vista)"
      class="panel-detalle"
      :mensaje="mensajeSeleccionado"
      :fecha="tiempoRelativo(mensajeSeleccionado.fecha)"
      :plantilla="plantillaDe(mensajeSeleccionado)"
      :archivos="archivosDe(mensajeSeleccionado)"
      :sale="saleProgramada(mensajeSeleccionado.programada_para)"
      :respondiendo="respondiendo"
      :guardando="guardando"
      @volver="router.back()"
      @responder="responderMensaje"
      @guardar="guardarRespuesta"
    />
    <p v-else class="panel-detalle vacio">
      <i class="bi bi-envelope-open" aria-hidden="true"></i>
      Elige un mensaje para leerlo y responder.
    </p>
  </div>

  <!-- modal confirmacion analizar con ia -->
  <div
    class="modal fade"
    id="iaModal"
    tabindex="-1"
    aria-labelledby="iaModalLabel"
    aria-hidden="true"
  >
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="iaModalLabel">Confirmar análisis IA</h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
            aria-label="Close"
          ></button>
        </div>
        <div class="modal-body">
          <p>
            ¿Estás seguro que deseas analizar los emails con IA? Este proceso
            puede tomar varios minutos.
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-eclose" data-bs-dismiss="modal">
            Cancelar
          </button>
          <button
            type="button"
            class="btn btn-econf"
            @click="ejecutarAnalisisIA"
          >
            Analizar
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- modal confirmacion responder a toda la campaña -->
  <div
    class="modal fade"
    id="responderTodos"
    tabindex="-1"
    aria-labelledby="responderTodosLabel"
    aria-hidden="true"
  >
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="responderTodosLabel">
            Confirmar respuestas
          </h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
            aria-label="Close"
          ></button>
        </div>
        <div class="modal-body">
          <p>
            ¿Estás seguro que deseas responder todos los emails de esta campaña?
            Este proceso puede tomar varios minutos.
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-eclose" data-bs-dismiss="modal">
            Cancelar
          </button>
          <button
            type="button"
            class="btn btn-econf"
            @click="ejecutarRespuestas"
          >
            Responder
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- modal confirmacion resetear analisis -->
  <div
    class="modal fade"
    id="resetear"
    tabindex="-1"
    aria-labelledby="resetearLabel"
    aria-hidden="true"
  >
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="resetearLabel">Resetear análisis</h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
            aria-label="Close"
          ></button>
        </div>
        <div class="modal-body">
          <p>
            ¿Estás seguro que deseas resetear todos los análisis de esta
            campaña?
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-eclose" data-bs-dismiss="modal">
            Cancelar
          </button>
          <button type="button" class="btn btn-econf" @click="ejecutarReset">
            Resetear
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- modal aviso, no hay emails analizadoss -->
  <div
    class="modal fade"
    id="noEmails"
    tabindex="-1"
    aria-labelledby="noEmailsLabel"
    aria-hidden="true"
  >
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="noEmailsLabel">No hay emails</h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
            aria-label="Close"
          ></button>
        </div>
        <div class="modal-body">
          <p>No hay emails analizados para enviar respuestas</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-eclose" data-bs-dismiss="modal">
            Cerrar
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- overlay de carga para respuestas -->

  <transition name="overlay">
    <div
      v-if="mostrandoOverlay"
      class="overlay-loading d-flex justify-content-center align-items-center"
    >
      <div
        class="card text-center p-4 shadow-lg text-light rounded-4 container-overlay"
      >
        <!-- spinner grande -->
        <div class="mb-3">
          <div
            class="spinner-grow text-light"
            style="width: 4rem; height: 4rem"
            role="status"
          >
            <span class="visually-hidden">Cargando...</span>
          </div>
        </div>

        <!-- texto principal -->
        <h5 class="mb-2">{{ textoOverlay }}</h5>

        <!-- subtítulo -->
        <small class="text-secondary subtitulo"
          >Esto puede tardar varios minutos...</small
        >
      </div>
    </div>
  </transition>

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
</template>

<script setup>
import { API } from "@/api";
import { ref, onMounted, onUnmounted, computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import Bandera from "./Bandera.vue";
import LoadingEmails from "./LoadingEmails.vue";
import MensajeBandeja from "./MensajeBandeja.vue";
import { codigoIdioma } from "@/idiomas";

const campañasEnviadas = ref([]);
const mensajesRecibidos = ref([]);
const isLoadingEmails = ref(false);
const campaniaActiva = ref(null);
const mensajeSeleccionado = ref(null);

// Estados para el overlay
const mostrandoOverlay = ref(false);
const textoOverlay = ref("");

const filtroActivo = ref("todos");

const busqueda = ref("");

// null: pendiente, 0: programado, 1: respondido, 2: revisión manual
const enFiltro = {
  todos: () => true,
  revision: (m) => m.estado === 2,
  programados: (m) => m.estado === 0,
  respondidos: (m) => m.estado === 1,
  pendientes: (m) => m.estado === null,
};

const filtros = computed(() =>
  [
    { clave: "todos", nombre: "Todos", icono: "bi-inbox" },
    { clave: "revision", nombre: "Revisión", icono: "bi-search" },
    { clave: "programados", nombre: "Programados", icono: "bi-clock" },
    { clave: "respondidos", nombre: "Respondidos", icono: "bi-check2-all" },
    { clave: "pendientes", nombre: "Pendientes", icono: "bi-hourglass-split" },
  ].map((f) => ({
    ...f,
    total: mensajesRecibidos.value.filter(enFiltro[f.clave]).length,
  })),
);

const estadoDe = (m) =>
  ({
    0: { nombre: `Programado${horaCorta(m.programada_para)}`, icono: "bi-clock", clase: "programado" },
    1: { nombre: "Respondido", icono: "bi-check2-all", clase: "respondido" },
    2: { nombre: "Requiere revisión", icono: "bi-search", clase: "requiere-revision" },
  })[m.estado] || {
    nombre: "Pendiente",
    icono: "bi-hourglass-split",
    clase: "pendiente",
  };

// sin tildes ni mayúsculas
const simple = (t) =>
  (t || "")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase();

const mensajesFiltrados = computed(() => {
  const buscado = simple(busqueda.value.trim());
  return mensajesRecibidos.value.filter(
    (m) =>
      enFiltro[filtroActivo.value](m) &&
      simple(`${m.nombre} ${m.asunto} ${m.mensaje}`).includes(buscado),
  );
});

// Funciones helper
const mostrarOverlay = (texto = "Procesando...") => {
  textoOverlay.value = texto;
  mostrandoOverlay.value = true;
};

const ocultarOverlay = () => {
  mostrandoOverlay.value = false;
};

// en celular, leer y responder son pasos del historial: el botón atrás del teléfono vuelve
const route = useRoute();
const router = useRouter();
const vista = computed(() => route.query.ver);

const pantallaPC = window.matchMedia("(min-width: 992px)");
const esPC = ref(pantallaPC.matches);
const alCambiarPantalla = (e) => (esPC.value = e.matches);
onMounted(() => pantallaPC.addEventListener("change", alCambiarPantalla));
onUnmounted(() => pantallaPC.removeEventListener("change", alCambiarPantalla));

const respondiendoPC = ref(false);
const respondiendo = computed(() =>
  esPC.value ? respondiendoPC.value : vista.value === "responder",
);
const guardando = ref(false);

const plantillaDe = (m) => {
  const p = respuestas_plantillas.value.find((x) => x.idioma === codigoIdioma(m.idioma));
  const artista =
    campañasEnviadas.value.find((c) => String(c.id) === String(campaniaActiva.value))?.artista || "";
  return p && { ...p, despedida: (p.despedida || "").replaceAll("{artista}", artista) };
};

const archivosDe = (m) => {
  const deCampana = archivos.value.filter(
    (a) => String(a.campaña_id) === String(campaniaActiva.value),
  );
  return {
    audio: deCampana.find((a) => a.tipo === "audio"),
    video: deCampana.find((a) => a.tipo === "video"),
    ficha: deCampana.find(
      (a) => a.tipo === "ficha" && a.idioma === codigoIdioma(m.idioma),
    ),
  };
};

const ultimaRevision = computed(() => {
  const c = campañasEnviadas.value.find(
    (x) => String(x.id) === String(campaniaActiva.value),
  );
  return c?.ultima_actualizacion_imap
    ? tiempoRelativo(c.ultima_actualizacion_imap)
    : "";
});

import dayjs from "dayjs";
import relativeTime from "dayjs/plugin/relativeTime";
import "dayjs/locale/es";

dayjs.extend(relativeTime);
dayjs.locale("es");

function tiempoRelativo(fechaOriginal) {
  return dayjs(fechaOriginal).fromNow();
}

// sin hora elegida salen a los 10 minutos de cada hora; con la campaña en pausa no sale ninguna
const MINUTO_RESPUESTAS = 10;
const enPausa = () =>
  campañasEnviadas.value.find((c) => String(c.id) === String(campaniaActiva.value))?.activa == 0;
const salidaDe = (para) => {
  const ahora = dayjs();
  return para
    ? dayjs(para)
    : ahora.add(ahora.minute() >= MINUTO_RESPUESTAS ? 1 : 0, "hour").minute(MINUTO_RESPUESTAS);
};
const horaCorta = (para) => {
  if (enPausa()) return ", en pausa";
  const salida = salidaDe(para);
  return salida.isSame(dayjs(), "day")
    ? salida.format("[, hoy] H:mm")
    : salida.format(", D MMM H:mm");
};
const saleProgramada = (para) => {
  if (enPausa()) return "Programada. Saldrá cuando reanudes la campaña";
  const ahora = dayjs();
  const salida = salidaDe(para);
  const dia = salida.isSame(ahora, "day")
    ? "hoy, "
    : salida.isSame(ahora.add(1, "day"), "day")
      ? "mañana, "
      : "el ";
  return `Programada para ${dia}${salida.format("dddd D [de] MMMM, H:mm")}`;
};

const respuestas_plantillas = ref([]);
const archivos = ref([]);

onMounted(() => {
  console.log("2do componente montado");

  fetch(`${API}/config/conex-campanas.php`)
    .then((res) => res.json())
    .then((json) => {
      campañasEnviadas.value = json;
      console.log("campEnviadas cargadas:", json);
    });

  fetch(`${API}/bandeja/respuestas_plantillas.php`)
    .then((res) => res.json())
    .then((json) => {
      respuestas_plantillas.value = json;
      console.log("respuestas plantillas cargadas:", json);
    });

  fetch(`${API}/archivos/conex-archivos.php`)
    .then((res) => res.json())
    .then((json) => {
      archivos.value = json;
      console.log("archivos cargados:", json);
    });
});

function resetEstado() {
  if (!campaniaActiva.value) {
    alert("No hay campaña seleccionada aún");
    return;
  }

  // Mostrar modal
  const modal = new bootstrap.Modal(document.getElementById("resetear"));
  modal.show();
}

function ejecutarReset() {
  const idCampaña = Number(campaniaActiva.value);
  console.log("ID campaña a enviar:", idCampaña);

  // Cerrar el modal primero
  const modal = bootstrap.Modal.getInstance(
    document.getElementById("resetear"),
  );
  modal.hide();

  fetch(`${API}/bandeja/reset_analisis.php`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id_campaña: idCampaña }),
  })
    .then((res) => res.json())
    .then((data) => {
      console.log("Respuesta del servidor:", data);
      if (data.ok) {
        mostrarToast(`Estado reiniciado exitosamente ✓ `);
        abrirBandeja(campaniaActiva.value);
      } else {
        mostrarToastError("Error: " + (data.error || "No se pudo reiniciar"));
      }
    })
    .catch((err) => {
      console.error("Error en fetch:", err);
      mostrarToastError("Error de conexión");
    });
}

function iaUpdate() {
  if (!campaniaActiva.value) {
    alert("No hay campaña seleccionada aún");
    return;
  }

  // Mostrar modal
  const modal = new bootstrap.Modal(document.getElementById("iaModal"));
  modal.show();
}

function ejecutarAnalisisIA() {
  const idCampaña = Number(campaniaActiva.value);
  console.log("ID campaña a enviar:", idCampaña);

  const modal = bootstrap.Modal.getInstance(document.getElementById("iaModal"));
  modal.hide();

  // 👉 Mostrar overlay con texto específico
  mostrarOverlay("Procesando análisis IA...");

  fetch(
    `${API}/bandeja/ia_update.php?id_campana=${idCampaña}`,
  )
    .then((res) => {
      if (!res.ok) {
        throw new Error(`HTTP error! status: ${res.status}`);
      }
      return res.json();
    })
    .then(({ listos, quedan, fallo }) => {
      if (listos) abrirBandeja(campaniaActiva.value);
      if (fallo) {
        mostrarToastError(`${fallo}. Quedan ${quedan} en Pendiente`);
      } else {
        mostrarToast("Análisis completado exitosamente ✓");
      }
    })
    .catch((err) => {
      console.error("Error en fetch:", err);
      mostrarToastError("Error de conexión o en el servidor");
    })
    .finally(() => {
      // 👉 Ocultar overlay
      ocultarOverlay();
    });
}

function responder() {
  if (!campaniaActiva.value) {
    alert("No hay campaña seleccionada aún");
    return;
  }

  // Mostrar el modal de confirmación
  const modal = new bootstrap.Modal(document.getElementById("responderTodos"));
  modal.show();
}

function ejecutarRespuestas() {
  const idCampaña = Number(campaniaActiva.value);
  console.log("ID campaña a responder:", idCampaña);

  // Cerrar el modal primero
  const modal = bootstrap.Modal.getInstance(
    document.getElementById("responderTodos"),
  );
  modal.hide();

  // 👉 Mostrar overlay reactivo
  mostrarOverlay("Respondiendo emails...");

  fetch(
    `${API}/bandeja/responder_campana.php?id_campana=${idCampaña}`,
  )
    .then((res) => {
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
      return res.json();
    })
    .then((data) => {
      console.log("Respuesta del servidor:", data);

      if (!data.error) {
        mostrarToast("Emails respondidos exitosamente ✓");
        abrirBandeja(campaniaActiva.value);
      } else {
        mostrarToastError(
          "Error: " + (data.message || "No se pudo responder la campaña"),
        );
      }
    })
    .catch((err) => {
      console.error("Error en fetch:", err);
      mostrarToastError("Error de conexión o en el servidor");
    })
    .finally(() => {
      // 👉 Ocultar overlay reactivo
      ocultarOverlay();
    });
}

const abrirBandeja = (id) => {
  campaniaActiva.value = id;

  console.log("Iniciando carga de emails, isLoadingEmails:", true);
  isLoadingEmails.value = true;

  const campana = campañasEnviadas.value.find((c) => c.id === id.toString());

  mensajesRecibidos.value = [];
  mensajeSeleccionado.value = null;

  return fetch(`${API}/bandeja/tabla_bandeja.php`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(campana),
  })
    .then((res) => res.json())
    .then((res) => {
      console.log("Respuesta desde PHP:", res);
      console.log("Finalizando carga, isLoadingEmails:", false);

      mensajesRecibidos.value = Array.isArray(res) ? res : [];
      isLoadingEmails.value = false;
    })
    .catch((err) => {
      console.error("Error al obtener los emails:", err);
      console.log("Error - ocultando loading, isLoadingEmails:", false);

      mensajesRecibidos.value = [];
      isLoadingEmails.value = false;
    });
};

// lo que llega o se responde aparece solo, sin recargar la página
const SEGUNDOS_EN_VIVO = 20;
let refrescando = false;
const refrescar = async () => {
  const id = campaniaActiva.value;
  if (!id || document.hidden || refrescando || guardando.value || isLoadingEmails.value) return;
  refrescando = true;
  try {
    const [mensajes, campanas] = await Promise.all([
      fetch(`${API}/bandeja/tabla_bandeja.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id }),
      }).then((res) => res.json()),
      fetch(`${API}/config/conex-campanas.php`).then((res) => res.json()),
    ]);
    // mientras tanto se pudo cambiar de campaña o guardar una respuesta
    if (id !== campaniaActiva.value || guardando.value || isLoadingEmails.value) return;
    if (Array.isArray(campanas)) campañasEnviadas.value = campanas;
    if (!Array.isArray(mensajes)) return;
    mensajesRecibidos.value = mensajes;
    // el que se está escribiendo no se toca
    if (mensajeSeleccionado.value && !respondiendo.value) {
      mensajeSeleccionado.value =
        mensajes.find((m) => m.id === mensajeSeleccionado.value.id) || mensajeSeleccionado.value;
    }
  } catch {
    // sin conexión: se intenta en la próxima vuelta
  } finally {
    refrescando = false;
  }
};
const enVivo = setInterval(refrescar, SEGUNDOS_EN_VIVO * 1000);
onMounted(() => document.addEventListener("visibilitychange", refrescar));
onUnmounted(() => {
  clearInterval(enVivo);
  document.removeEventListener("visibilitychange", refrescar);
});

const abrirMensaje = (mensaje) => {
  mensajeSeleccionado.value = mensaje;
  // lo respondido y lo programado se abre para leer; para cambiarlo está el botón
  respondiendoPC.value = ![0, 1].includes(mensaje.estado);
  if (!esPC.value) router.push({ query: { ver: "mensaje" } });
};

const responderMensaje = () => {
  respondiendoPC.value = true;
  if (!esPC.value) router.push({ query: { ver: "responder" } });
};

const guardarRespuesta = (datos, archivosNuevos) => {
  guardando.value = true;
  if (datos.ahora) mostrarOverlay("Enviando respuesta...");

  const envio = new FormData();
  envio.append("datos", JSON.stringify(datos));
  archivosNuevos.forEach((f) => envio.append("adjuntos[]", f));

  fetch(`${API}/bandeja/update_bandeja.php`, {
    method: "POST",
    body: envio,
  })
    .then((res) => res.json())
    .then((data) => {
      if (!data.ok) {
        mostrarToastError(data.error || "No se pudo guardar la respuesta");
        if (!data.guardada) return;
      } else if (datos.ahora) {
        mostrarToast(
          data.modo_prueba
            ? "Enviada al correo de prueba ✓"
            : "Respuesta enviada ✓",
        );
      } else {
        mostrarToast(
          datos.estado === 0
            ? saleProgramada(datos.programada_para)
            : "No se envía: queda en Revisión ✓",
        );
      }
      if (!esPC.value) router.go(vista.value === "responder" ? -2 : -1);
      const queda = data.ok && !datos.ahora && esPC.value;
      abrirBandeja(campaniaActiva.value).then(() => {
        // la programada sigue a la vista, ya no para escribir sino con su hora
        const m = queda && mensajesRecibidos.value.find((x) => x.id == datos.id_respuesta);
        if (m) abrirMensaje(m);
      });
    })
    .catch(() => mostrarToastError("No se pudo guardar la respuesta"))
    .finally(() => {
      guardando.value = false;
      ocultarOverlay();
    });
};

/* toggle menu debug */
const showDebugMenu = ref(false);

const toggleDebugMenu = () => {
  showDebugMenu.value = !showDebugMenu.value;
};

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

// actualiozar bandeja seleccionada
</script>

<style scoped>
@import "../assets/echo-style.css";

.bandeja {
  display: grid;
  grid-template-columns: minmax(380px, 36%) 1fr;
  height: calc(100dvh - 96px);
  border: 1px solid var(--linea-echo);
  border-radius: 12px;
  overflow: hidden;
  background: white;
}

.lista {
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-right: 1px solid var(--linea-echo);
}

.panel-detalle {
  min-height: 0;
}

.cabecera {
  display: grid;
  gap: 10px;
  padding: 12px 16px;
  background: var(--fondo-echo);
}

.cabecera small {
  color: var(--medium-echo);
}

.campana {
  min-height: 46px;
  font-weight: 600;
}

.buscador {
  position: relative;
}

.buscador i {
  position: absolute;
  top: 50%;
  left: 14px;
  transform: translateY(-50%);
  color: var(--medium-echo);
}

.buscador input {
  min-height: 46px;
  padding-left: 42px;
}

.filtros-estado {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 6px;
}

.filtros-estado button {
  --color-estado: var(--dark-echo);
  grid-column: span 2;
  min-height: 58px;
  padding: 4px 0 6px;
  border: 1.5px solid var(--linea-echo);
  border-radius: 10px;
  background: white;
  box-shadow: inset 0 -4px 0 var(--color-estado);
  color: var(--tinta-echo);
  font-size: 0.84rem;
}

.filtros-estado span {
  display: block;
  font-size: 1.15rem;
  font-weight: 700;
}

.filtros-estado i {
  color: var(--color-estado);
  font-size: 1rem;
}

.filtros-estado .revision {
  --color-estado: var(--cta-echo);
}

.filtros-estado button:nth-child(n + 4) {
  grid-column: span 3;
}

.filtros-estado .programados {
  --color-estado: var(--confirm-echo);
}

.filtros-estado .respondidos {
  --color-estado: var(--medium-echo);
}

.filtros-estado .pendientes {
  --color-estado: var(--accion-echo);
}

.filtros-estado button[aria-pressed="true"] {
  border-color: var(--color-estado);
  background: var(--color-estado);
  color: white;
}

.filtros-estado .pendientes[aria-pressed="true"],
.filtros-estado .pendientes[aria-pressed="true"] i {
  color: var(--dark-echo);
}

.filtros-estado button[aria-pressed="true"] i {
  color: inherit;
}

.mensajes {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
}

.card-message {
  display: block;
  width: 100%;
  padding: 12px 16px;
  border: 0;
  border-bottom: 1px solid var(--linea-echo);
  background: white;
  color: var(--tinta-echo);
  text-align: left;
}

.card-message > span {
  display: block;
}

.card-message > .linea {
  display: flex;
  align-items: center;
  gap: 8px;
}

.linea strong {
  flex: 1;
  min-width: 0;
  font-size: 1.05rem;
  overflow-wrap: anywhere;
}

.linea small {
  font-size: 0.9rem;
}

.linea small,
.extracto {
  color: var(--medium-echo);
}

.asunto {
  margin-top: 4px;
  font-weight: 600;
}

.card-message > .extracto {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  overflow-wrap: anywhere;
}

.card-message > .estado {
  width: fit-content;
  margin: 8px 0 0 auto;
  padding: 4px 10px;
  border-radius: 7px;
  font-size: 0.92rem;
  font-weight: 600;
}

.card-message.abierto {
  background: var(--fondo-echo);
  box-shadow: inset 4px 0 0 var(--accion-echo);
}

.bandeja button:focus-visible {
  outline: 3px solid var(--accion-echo);
  outline-offset: -3px;
}

.vacio {
  margin: 0;
  padding: 48px 24px;
  color: var(--medium-echo);
  font-size: 1.05rem;
  text-align: center;
}

.vacio i {
  display: block;
  margin-bottom: 8px;
  font-size: 2.2rem;
}

@media (max-width: 991px) {
  .bandeja {
    display: block;
    height: auto;
    margin-inline: -8px;
    border: 0;
    border-radius: 0;
    overflow: visible;
  }

  .lista {
    border: 0;
  }

  .panel-detalle.vacio {
    display: none;
  }
}

.programado {
  background: var(--confirm-echo);
  color: var(--light-echo);
}

.requiere-revision {
  background: var(--cta-echo);
  color: var(--bright-echo);
}

.respondido {
  background: var(--medium-echo);
  color: var(--bright-echo);
}

.pendiente {
  background: var(--alert-echo);
  color: var(--dark-echo);
}

/* Estilos adicionales para el modal */
.modal-content-echo {
  background: var(--bright-echo);
  border: 2px solid var(--medium-echo);
}

.modal-header {
  background: var(--dark-echo);
  color: var(--light-echo);
  border-bottom: 2px solid var(--medium-echo);
}

.modal-title {
  color: var(--light-echo);
}

.btn-close {
  filter: invert(1);
}

.modal-body {
  background: var(--bright-echo);
  color: var(--dark-echo);
}

.modal-footer {
  background: var(--dark-echo);
  border-top: 1px solid var(--medium-echo);
}

/* boton toggle */
.debug-toggle {
  position: fixed;
  top: 8px;
  right: 92px;
  width: 45px;
  height: 45px;
  background: var(--medium-echo);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 1031;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.debug-toggle:hover {
  background: var(--dark-echo);
  transform: rotate(90deg);
}

/* Menú debug oculto */
.menu-debug {
  position: fixed;
  top: 64px;
  right: -420px;
  width: fit-content;
  background: var(--bright-echo);
  border-radius: 15px;
  padding: 8px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  z-index: 1000;
  transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

/* asomar menú */
.menu-debug.show {
  right: 20px;
}

.menu-debug .btn {
  background: var(--bright-echo);
  color: var(--dark-echo);
  border: 1px solid var(--medium-echo);
  padding: 4px 15px;
  margin-inline: 8px;
  border-radius: 8px;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.menu-debug .btn:hover {
  background: var(--medium-echo);
  color: white;
}
</style>
