<template>
  <!-- <h1> ESTAMOS EN CAMPAÑAS </h1> -->

  <div class="container mt-4">
    <table class="table tabla-campanas">
      <thead class="table-dark ma-table rounded overflow-hidden">
        <tr>
          <th>Campaña</th>

          <th>Genero</th>
          <th>Link</th>
          <th>Fecha</th>
          <th>Firma</th>
          <th>Activa</th>
          <th>Estadisticas</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="c in [...campanas].reverse()" :key="c.id">
          <td>
            <div class="colum-campana">
              <div>
                <h4>{{ c.nombre_lanzamiento }}</h4>
              </div>
              <div>
                <h5>{{ c.artista }} - {{ c.tipo_de_lanzamiento }}</h5>
              </div>
            </div>
          </td>

          <td class="align-middle dato">{{ c.music_genre }}</td>

          <td class="align-middle leLien">
            <a :href="c.enlace" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-youtube"></i>
            </a>
          </td>

          <td class="align-middle dato text-nowrap">{{ c.fecha_creacion.split(" ")[0] }}</td>

          <td class="align-middle dato">{{ c.sender_name }}</td>

          <td class="activeColum align-middle">
            <div
              class="status-indicator d-flex flex-column align-items-center justify-content-center"
            >
              <div v-if="c.activa == 2" class="cerrada-label">CERRADA</div>

              <button
                v-if="c.activa == 4"
                type="button"
                class="btn-econf"
                @click="abrirModalLanzar(c)"
              >
                Revisar y lanzar
              </button>

              <label
                v-if="c.activa != 2 && c.activa != 4"
                class="toggle-switch"
              >
                <input
                  class="slideActive"
                  type="checkbox"
                  :checked="c.activa != 0"
                  @click.prevent="modalConfirmarPausar(c)"
                />
                <span class="slider"></span>
              </label>

              <div class="status-dot active"></div>
              <span class="status-text">
                {{ textoEstado(c) }}
                <button v-if="cierra[c.id]" type="button" class="advertencia" :aria-label="cierra[c.id]">
                  <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                  <span class="globo" aria-hidden="true">{{ cierra[c.id] }}</span>
                </button>
              </span>
              <router-link
                v-if="c.motivo_pausa"
                to="/cuentas"
                class="fallo-cuenta"
              >
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                {{ c.motivo_pausa }}
              </router-link>

              <div v-if="c.activa == 4 && c.programada_para" class="cuenta">
                <div>{{ fechaLarga(c.programada_para) }}</div>
                <div class="progress">
                  <div
                    class="progress-bar"
                    :style="{ width: avance(c) + '%' }"
                  ></div>
                </div>
                <div>{{ tiempoRestante(c.programada_para) }}</div>
                <button type="button" class="cancelar" :disabled="lanzando" @click="cancelarLanzamiento(c)">
                  Cancelar lanzamiento
                </button>
              </div>
            </div>
          </td>

          <td class="align-middle text-center estadisticas">
            <button
              type="button"
              data-bs-toggle="modal"
              data-bs-target="#modalEstadisticas"
              :aria-label="`Estadísticas de ${c.nombre_lanzamiento}`"
              @click="cargarEstadisticasCampaña(c.id)"
            >
              <i class="fa-solid fa-chart-simple"></i>
              <span>Estadísticas</span>
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <EstadisticasCampana :datos="datosEstadisticas" />

  <!-- modal confirmar pausar -->

  <div
    class="modal fade"
    id="modalConfirmarPausar"
    tabindex="-1"
    aria-hidden="true"
  >
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-dark">
        <div class="modal-header">
          <h5 class="modal-title">Confirmar este cambio?</h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
          ></button>
        </div>
        <div class="modal-body mod-delete">
          ¿Estás seguro de que deseas este cambio de estado?
          <p v-if="errorCambio" class="text-danger mt-2 mb-0">{{ errorCambio }}</p>
        </div>
        <div class="form-actions d-flex justify-content-end">
          <button class="btn-edark" data-bs-dismiss="modal">Cancelar</button>

          <button class="btn-econf" :disabled="cambiando" @click="confirmarCambioEstado">
            {{ cambiando ? "Probando la cuenta..." : "Cambiar" }}
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- modal lanzar o programar -->

  <div class="modal fade" id="modalLanzar" tabindex="-1" aria-hidden="true">
    <div
      class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"
    >
      <div class="modal-content text-dark" v-if="campanaALanzar">
        <div class="modal-header">
          <h5 class="modal-title">
            Lanzar {{ campanaALanzar.nombre_lanzamiento }}
          </h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
          ></button>
        </div>
        <div class="modal-body mod-delete">
          <p v-if="esModoPrueba">
            Modo de prueba: se enviará a los correos de prueba, no a los medios.
          </p>
          <p v-if="campanaALanzar.programada_para" class="fecha-puesta">
            <i class="bi bi-clock" aria-hidden="true"></i>
            Programada para el {{ fechaLarga(campanaALanzar.programada_para) }}
          </p>
          <p>Se enviará a {{ contactos.length }} contactos:</p>
          <div class="lista-contactos">
            <table class="table table-sm mb-0">
              <tbody>
                <tr v-for="contacto in contactos" :key="contacto.id">
                  <td>{{ contacto.name }}</td>
                  <td>{{ contacto.email || "sin correo" }}</td>
                  <td>{{ contacto.country }}</td>
                  <td>{{ contacto.media_type }}</td>
                  <td>{{ contacto.secondary_language }}</td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn-close"
                      :aria-label="`Retirar ${contacto.name}`"
                      title="Retirar de la lista"
                      @click="retirarContacto(contacto)"
                    ></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="campanaQueSeCierra">
            Al lanzarla se cerrará "{{ campanaQueSeCierra.nombre_lanzamiento }}"
            de {{ campanaQueSeCierra.artista }}, que usa la misma cuenta.
          </p>
          <label for="fechaLanzamiento">Programar para</label>
          <input
            id="fechaLanzamiento"
            v-model="fechaLanzamiento"
            type="datetime-local"
            class="form-control"
          />
          <p v-if="sinGuardar" class="sin-guardar" role="alert">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            {{
              quisoCerrar
                ? "Esa hora no se guardó. Pulsa Programar, o cierra otra vez para salir sin programar."
                : "Todavía no está programada. Falta pulsar Programar."
            }}
          </p>
        </div>
        <div class="form-actions d-flex flex-wrap justify-content-end">
          <p v-if="errorLanzar" class="text-danger w-100 mb-1">{{ errorLanzar }}</p>
          <button
            v-if="campanaALanzar.programada_para"
            class="btn-edark"
            @click="enviarLanzamiento({ programada_para: null })"
          >
            Cancelar lanzamiento
          </button>
          <button
            :class="sinGuardar ? 'btn-econf' : 'btn-edark'"
            :disabled="!fechaLanzamiento || lanzando"
            @click="enviarLanzamiento({ programada_para: fechaLanzamiento })"
          >
            Programar
          </button>
          <button
            :class="sinGuardar ? 'btn-edark' : 'btn-econf'"
            :disabled="!contactos.length || lanzando"
            @click="enviarLanzamiento({})"
          >
            {{ lanzando ? "Probando la cuenta..." : "Lanzar ahora" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { API } from "@/api";
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import EstadisticasCampana from "./EstadisticasCampana.vue";

import "bootstrap/dist/js/bootstrap.bundle.min.js";

function elAlert() {
  alert("el a a a alert");
}

const datosEstadisticas = ref(null);
const cargandoEstadisticas = ref(false);

const idPendientePausar = ref(null);

function textoEstado(c) {
  if (c.activa == 4) return c.programada_para ? "Programada" : "En espera";
  if (c.activa == 0) return "Pausada";
  return c.activa == 3 ? "En proceso" : "Activa";
}

// reloj para la cuenta regresiva
const ahora = ref(Date.now());
const aFecha = (texto) => new Date(texto.replace(" ", "T"));

const reloj = setInterval(() => {
  ahora.value = Date.now();
  // ya llegó la hora: recargar hasta que el cron la lance
  const vencida = campanas.value.some(
    (c) =>
      c.activa == 4 &&
      c.programada_para &&
      aFecha(c.programada_para) <= ahora.value,
  );
  if (vencida) cargarCampanas();
}, 15000);
onUnmounted(() => clearInterval(reloj));

function fechaLarga(texto) {
  return aFecha(texto).toLocaleString("es", {
    weekday: "long",
    day: "numeric",
    month: "long",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function tiempoRestante(texto) {
  const minutos = Math.ceil((aFecha(texto) - ahora.value) / 60000);
  if (minutos <= 0) return "Lanzando...";

  const partes = [
    [Math.floor(minutos / 1440), "día"],
    [Math.floor((minutos % 1440) / 60), "hora"],
    [minutos % 60, "minuto"],
  ]
    .filter(([n]) => n > 0)
    .slice(0, 2);
  const verbo = partes[0][0] === 1 ? "Falta" : "Faltan";
  return `${verbo} ${partes
    .map(([n, unidad]) => `${n} ${unidad}${n === 1 ? "" : "s"}`)
    .join(" y ")}`;
}

// de la creación de la campaña a la hora de lanzamiento
function avance(c) {
  const inicio = aFecha(c.fecha_creacion);
  const total = aFecha(c.programada_para) - inicio;
  return Math.min(100, Math.max(0, ((ahora.value - inicio) / total) * 100));
}

const contactos = ref([]);
const esModoPrueba = ref(false);

async function cargarContactos(id) {
  contactos.value = [];
  try {
    const res = await fetch(
      `${API}/campanas/contactos_campana.php?id_campana=${id}`,
    );
    const data = await res.json();
    contactos.value = data.contactos;
    esModoPrueba.value = data.modo_prueba;
  } catch (err) {
    console.error("Error:", err);
    errorLanzar.value = "No se pudo cargar la lista de contactos";
  }
}

async function retirarContacto(contacto) {
  errorLanzar.value = "";
  try {
    const res = await fetch(
      `${API}/campanas/retirar_contacto.php`,
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: contacto.id }),
      },
    );
    const data = await res.json();
    if (data.success) {
      contactos.value = contactos.value.filter((c) => c.id !== contacto.id);
    } else {
      errorLanzar.value = data.error;
    }
  } catch (err) {
    console.error("Error:", err);
    errorLanzar.value = "Error de conexión";
  }
}

const campanaALanzar = ref(null);
const fechaLanzamiento = ref("");
const errorLanzar = ref("");
// elegir la hora en el calendario no la programa: que no se cierre la ventana creyendo que sí
const horaGuardada = computed(
  () => campanaALanzar.value?.programada_para?.slice(0, 16).replace(" ", "T") || "",
);
const sinGuardar = computed(
  () => !!fechaLanzamiento.value && fechaLanzamiento.value !== horaGuardada.value,
);
const quisoCerrar = ref(false);
const alCerrar = (e) => {
  if (e.target.id !== "modalLanzar" || !sinGuardar.value || lanzando.value || quisoCerrar.value) return;
  e.preventDefault();
  quisoCerrar.value = true;
};
onMounted(() => document.addEventListener("hide.bs.modal", alCerrar));
onUnmounted(() => document.removeEventListener("hide.bs.modal", alCerrar));
watch(fechaLanzamiento, () => (quisoCerrar.value = false));
// mientras el servidor prueba la cuenta de envío
const lanzando = ref(false);

// solo puede haber una campaña abierta por cuenta de correo
const campanaQueSeCierra = computed(() =>
  campanas.value.find(
    (c) =>
      c.id_email_account == campanaALanzar.value?.id_email_account &&
      [0, 1, 3].includes(Number(c.activa)),
  ),
);

// lo que va a pasar solo: al arrancar, cada campaña cierra a la que esté abierta con su misma cuenta
const cierra = computed(() => {
  const abierta = {};
  const avisos = {};
  campanas.value
    .filter((c) => [0, 1, 3].includes(Number(c.activa)))
    .forEach((c) => (abierta[c.id_email_account] = c));
  const avisar = (c, cuando) => {
    const a = abierta[c.id_email_account];
    if (!a) return;
    const falta = a.activa == 3 ? " Lo que le falte por enviar ya no sale." : "";
    avisos[c.id] = `${cuando} se cierra «${a.nombre_lanzamiento}», porque usan la misma cuenta.${falta}`;
  };
  const enEspera = campanas.value.filter((c) => c.activa == 4);
  enEspera.filter((c) => !c.programada_para).forEach((c) => avisar(c, "Al lanzarla"));
  enEspera
    .filter((c) => c.programada_para)
    .sort((a, b) => a.programada_para.localeCompare(b.programada_para))
    .forEach((c) => {
      avisar(c, `Se lanza el ${fechaLarga(c.programada_para)}. A esa hora`);
      abierta[c.id_email_account] = c;
    });
  return avisos;
});

function abrirModalLanzar(campana) {
  campanaALanzar.value = campana;
  fechaLanzamiento.value =
    campana.programada_para?.slice(0, 16).replace(" ", "T") || "";
  errorLanzar.value = "";
  quisoCerrar.value = false;
  cargarContactos(campana.id);
  bootstrap.Modal.getOrCreateInstance(
    document.getElementById("modalLanzar"),
  ).show();
}

// vuelve a En espera: no se borra nada y se puede programar otra vez
function cancelarLanzamiento(campana) {
  campanaALanzar.value = campana;
  enviarLanzamiento({ programada_para: null });
}

async function enviarLanzamiento(datos) {
  errorLanzar.value = "";
  lanzando.value = true;
  try {
    const res = await fetch(
      `${API}/campanas/lanzar_campana.php`,
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: campanaALanzar.value.id, ...datos }),
      },
    );
    const data = await res.json();
    if (!data.success) {
      errorLanzar.value = data.error;
      return;
    }
    bootstrap.Modal.getInstance(document.getElementById("modalLanzar"))?.hide();
    cargarCampanas();
  } catch (err) {
    console.error("Error:", err);
    errorLanzar.value = "Error de conexión";
  } finally {
    lanzando.value = false;
  }
}

function modalConfirmarPausar(campana) {
  idPendientePausar.value = campana;
  errorCambio.value = "";
  const modal = new bootstrap.Modal(
    document.getElementById("modalConfirmarPausar"),
  );
  modal.show();
}

const errorCambio = ref("");
const cambiando = ref(false);

async function confirmarCambioEstado() {
  if (!(await actualizarActiva(idPendientePausar.value))) return;
  const modal = bootstrap.Modal.getInstance(
    document.getElementById("modalConfirmarPausar"),
  );
  modal.hide();
}

function cargarEstadisticasCampaña(campaniaId) {
  cargandoEstadisticas.value = true;
  datosEstadisticas.value = null;

  fetch(
    `${API}/campanas/chart.php?campana_id=${campaniaId}`,
  )
    .then((response) => response.json())
    .then((data) => {
      datosEstadisticas.value = data;
      cargandoEstadisticas.value = false;
    })
    .catch((err) => {
      console.error("Error cargando estadísticas:", err);
      cargandoEstadisticas.value = false;
    });
}

const campanas = ref([]);

const campanasTest = [
  {
    id: 1,
    nombre_lanzamiento: "Nocturne des Cimes",
    artista: "Ensemble Lumière",
    tipo_de_lanzamiento: "Álbum",
    music_genre: "Classical",
    enlace: "https://youtu.be/abc123",
    fecha_creacion: "2025-07-10 14:30:00",
    sender_name: "Claire Dumas",
    activa: 1,
  },
  {
    id: 2,
    nombre_lanzamiento: "Echoes of Han",
    artista: "Seo Yuna Trio",
    tipo_de_lanzamiento: "EP",
    music_genre: "Jazz",
    enlace: "https://youtu.be/def456",
    fecha_creacion: "2025-07-11 10:20:00",
    sender_name: "Yuna Seo",
    activa: 1,
  },
  {
    id: 3,
    nombre_lanzamiento: "Raíces del Sur",
    artista: "Grupo Tierra Libre",
    tipo_de_lanzamiento: "Single",
    music_genre: "World",
    enlace: "https://youtu.be/ghi789",
    fecha_creacion: "2025-07-12 18:45:00",
    sender_name: "Carlos Molina",
    activa: 0,
  },
  {
    id: 4,
    nombre_lanzamiento: "Весенний свет",
    artista: "Ансамбль Белый Ветер",
    tipo_de_lanzamiento: "Álbum",
    music_genre: "Classical",
    enlace: "https://youtu.be/jkl012",
    fecha_creacion: "2025-07-13 09:10:00",
    sender_name: "Irina Volnova",
    activa: 1,
  },
  {
    id: 5,
    nombre_lanzamiento: "Desierto Azul",
    artista: "Luz y Arena",
    tipo_de_lanzamiento: "EP",
    music_genre: "World",
    enlace: "https://youtu.be/mno345",
    fecha_creacion: "2025-07-14 12:00:00",
    sender_name: "Gabriela M.",
    activa: 2,
  },
  {
    id: 6,
    nombre_lanzamiento: "Moonlight Sketches",
    artista: "The Velvet Quintet",
    tipo_de_lanzamiento: "Single",
    music_genre: "Jazz",
    enlace: "https://youtu.be/pqr678",
    fecha_creacion: "2025-07-15 13:50:00",
    sender_name: "J. Hillman",
    activa: 1,
  },
  {
    id: 7,
    nombre_lanzamiento: "Montagnes Sacrées",
    artista: "Trio Nomade",
    tipo_de_lanzamiento: "Álbum",
    music_genre: "World",
    enlace: "https://youtu.be/stu901",
    fecha_creacion: "2025-07-16 17:20:00",
    sender_name: "Luc Renard",
    activa: 0,
  },
  {
    id: 8,
    nombre_lanzamiento: "Haenyeo",
    artista: "Nam Jisoo Project",
    tipo_de_lanzamiento: "EP",
    music_genre: "World",
    enlace: "https://youtu.be/vwx234",
    fecha_creacion: "2025-07-17 20:00:00",
    sender_name: "Nam Jisoo",
    activa: 1,
  },
  {
    id: 9,
    nombre_lanzamiento: "Suite para un Río",
    artista: "Orquesta Nuevo Ande",
    tipo_de_lanzamiento: "Álbum",
    music_genre: "Classical",
    enlace: "https://youtu.be/yz1234",
    fecha_creacion: "2025-07-18 08:25:00",
    sender_name: "R. Valdivia",
    activa: 1,
  },
  {
    id: 10,
    nombre_lanzamiento: "Frozen Stars",
    artista: "Nordic Pulse Ensemble",
    tipo_de_lanzamiento: "Single",
    music_genre: "Classical",
    enlace: "https://youtu.be/abc567",
    fecha_creacion: "2025-07-19 11:15:00",
    sender_name: "E. Johansen",
    activa: 0,
  },
  {
    id: 11,
    nombre_lanzamiento: "La Tarde Azul",
    artista: "Dúo Bruma",
    tipo_de_lanzamiento: "EP",
    music_genre: "Jazz",
    enlace: "https://youtu.be/def890",
    fecha_creacion: "2025-07-20 14:55:00",
    sender_name: "Lucía Barrios",
    activa: 2,
  },
  {
    id: 12,
    nombre_lanzamiento: "Зов земли",
    artista: "Голос Байкала",
    tipo_de_lanzamiento: "Álbum",
    music_genre: "World",
    enlace: "https://youtu.be/ghi321",
    fecha_creacion: "2025-07-21 19:30:00",
    sender_name: "Yelena M.",
    activa: 1,
  },
  {
    id: 13,
    nombre_lanzamiento: "Bordes",
    artista: "Cecilia Collazos",
    tipo_de_lanzamiento: "Ep",
    music_genre: "World music",
    enlace: "https://youtu.be/ghi321",
    fecha_creacion: "2025-07-21 19:30:00",
    sender_name: "Morgana Aoul.",
    activa: 1,
  },
  {
    id: 14,
    nombre_lanzamiento: "Corre y salta",
    artista: "Nena pioson",
    tipo_de_lanzamiento: "Álbum",
    music_genre: "Jazz",
    enlace: "https://youtu.be/ghi321",
    fecha_creacion: "2025-07-21 19:30:00",
    sender_name: "Alan",
    activa: 1,
  },
];

function cargarCampanas() {
  fetch(`${API}/config/conex-campanas.php`)
    .then((response) => {
      if (!response.ok) {
        throw new Error("Error al traer campañas: " + response.status);
      }
      return response.json();
    })
    .then((json) => {
      console.log("campañas cargadas: ", json);
      campanas.value = json;
    })
    .catch((err) => {
      console.error("Error en la respuesta de campañas: ", err);
    });
}

onMounted(cargarCampanas);

// pausar, o reanudar si la cuenta de envío pasa la prueba
function actualizarActiva(campana) {
  errorCambio.value = "";
  cambiando.value = true;
  return fetch(`${API}/campanas/actualizar_estado.php`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id: campana.id, activa: campana.activa != 0 ? 0 : 1 }),
  })
    .then((res) => res.json())
    .then((data) => {
      if (!data.success) throw new Error(data.error);
      campana.activa = data.activa;
      campana.motivo_pausa = null;
      return true;
    })
    .catch((err) => {
      errorCambio.value = err.message || "Error de conexión";
    })
    .finally(() => (cambiando.value = false));
}

</script>

<style scoped>
.fecha-puesta {
  padding: 12px 14px;
  border: 1px solid var(--accion-echo);
  border-radius: 12px;
  font-weight: 600;
}
.sin-guardar {
  margin: 10px 0 0;
  color: var(--accion-echo);
  font-weight: 600;
}
.cancelar {
  padding: 4px 8px;
  border: 0;
  background: none;
  color: inherit;
  text-decoration: underline;
}
.advertencia {
  position: relative;
  padding: 4px 6px;
  border: 0;
  background: none;
  color: var(--accion-echo);
  line-height: 1;
}
.globo {
  position: absolute;
  top: calc(100% + 6px);
  right: -60px;
  z-index: 20;
  width: 250px;
  padding: 12px 14px;
  border: 1px solid var(--accion-echo);
  border-radius: 12px;
  background: #152838;
  box-shadow: 0 8px 24px rgb(0 0 0 / 0.45);
  color: white;
  font-size: 0.95rem;
  font-weight: 400;
  line-height: 1.4;
  text-align: left;
  white-space: normal;
  visibility: hidden;
  opacity: 0;
  transition: opacity 0.15s;
}
@media (max-width: 991px) {
  .globo {
    right: auto;
    left: -90px;
    width: 240px;
  }
}
.advertencia:hover .globo,
.advertencia:focus .globo {
  visibility: visible;
  opacity: 1;
}

.status-indicator:has(.cuenta) {
  height: auto;
  max-height: none;
  padding: 0.5rem 0;
}

.cuenta {
  width: 100%;
  font-size: 0.85rem;
  text-align: center;
}

.cuenta .progress {
  height: 6px;
  margin: 4px 0;
}

.cuenta .progress-bar {
  background-color: var(--confirm-echo);
}

.lista-contactos {
  max-height: 40vh;
  overflow-y: auto;
  margin-bottom: 1rem;
}

.lista-contactos .table {
  box-shadow: none;
}

.lista-contactos tr,
.lista-contactos tr:last-child,
.lista-contactos td {
  background: transparent !important;
  color: inherit;
  font-size: 0.9rem;
}

/* :root {
  --dark-echo: #374d5f;
  --medium-echo: #6f8ba2;
  --light-echo: #cbd5df;
  --cta-echo: rgb(102, 29, 29);
  --rojo-echo: #aa1a1a;
  --bright-echo: rgba(242, 252, 250, 0.774);
  --confirm-echo: #1e5329;
} */

.table {
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 2px -4px 28px var(--dark-echo);
}

.ma-table {
  padding: 0;
}

/* encabezado */
th {
  background-color: var(--dark-echo) !important;
  color: var(--light-echo) !important;
  padding: 10px;
  font-size: 1.2rem;
}

/*filas*/

tr {
  padding: 0;
  background: linear-gradient(
    90deg,
    var(--dark-echo) 35%,
    var(--medium-echo) 100%
  );
  transition: background 0.6s ease;
}

tr:hover {
  background: linear-gradient(
    90deg,
    var(--dark-echo) 15%,
    var(--medium-echo) 100%
  );
}

td,
.status-text {
  background-color: rgba(39, 38, 38, 0.068);
  color: var(--light-echo);
  padding: 8px 8;
  font-size: 1.2em;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.colum-campana {
  /* border: 1px solid rgba(153, 205, 50, 0.397); */
  padding-left: 16px;
}

h4 {
  color: var(--bright-echo);
  font-size: 1em;
}

h5 {
  color: var(--medium-echo);
  font-size: 0.9rem;
}

a {
  /* color: var(--rojo-echo); */
  font-size: 1.5em;
  color: var(--light-echo);
  transition: color 0.3s ease;
}

/* a:hover{
	color: var(--cta-echo);
	text-decoration: none;
} */

.status-text {
  background-color: none;
}

.activeColum {
  padding-inline: 1px;
}

.estadisticas button {
  border: 0;
  background: none;
  color: inherit;
}

.estadisticas button span {
  display: none;
}

.slideActive {
  width: 60px;
}

.status-indicator {
  position: relative; /* esto es clave */
  display: flex;
  justify-content: space-between;
  align-items: center;
  height: 60px; /* puedes ajustar según tu diseño */
}

.cerrada-label {
  position: absolute;
  top: 12px;
  left: 50%;
  transform: translateX(-50%) rotate(-15deg);
  background-color: var(--rojo-echo) !important;
  color: rgb(226, 228, 222);
  font-size: 1rem;
  font-weight: bold;
  padding: 4px 10px;
  border: 2px solid white;
  border-radius: 5px;
  box-shadow: 0 0 6px rgba(255, 0, 0, 0.6);
  pointer-events: none;
  z-index: 3;
}

.slider {
  background-color: rgba(0, 255, 255, 0.048);
  color: black;
}


.modal {
  padding-right: 0 !important;
}

#modalConfirmarPausar,
#modalLanzar {
  backdrop-filter: blur(2px) saturate(130%);
  background-color: rgba(8, 47, 56, 0.322);
}

#modalConfirmarPausar,
#modalLanzar {
  padding-inline: 0;
}

#modalConfirmarPausar .form-actions,
#modalLanzar .form-actions {
  padding-right: 0.5rem;
}

#modalConfirmarPausar .text-dark,
#modalLanzar .text-dark {
  padding-bottom: 1rem;
}

.text-dark {
  background-color: var(--dark-echo);
}

.mod-delete {
  background-color: var(--light-echo);
}

.form-actions,
.modal-footer {
  margin-top: 1rem;
}

body.modal-open {
  overflow-x: hidden !important;
}

body.modal-open {
  overflow-x: hidden !important;
}

.form-actions,
.modal-footer {
  margin-top: 1rem;
}

.text-dark {
  background-color: var(--dark-echo);
}

h2.card-title {
  color: var(--bright-echo);
  font-size: 1.5rem;
  margin-bottom: 0.5rem;
}

.btn-edark {
  background: var(--dark-echo);
  color: var(--light-echo);
  border: 1px solid var(--medium-echo);
  padding: 8px 20px;
  border-radius: 8px;
  transition: all 0.3s ease;
}

.btn-edark:hover {
  background: var(--medium-echo);
  color: white;
  transform: translateY(-1px);
}
</style>
