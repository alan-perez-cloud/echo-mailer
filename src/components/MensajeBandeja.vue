<template>
  <article class="mensaje-abierto" :class="{ respondiendo }">
    <header class="barra-volver">
      <button type="button" aria-label="Volver" @click="$emit('volver')">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
      </button>
      <i aria-hidden="true" class="bi" :class="respondiendo ? 'bi-reply' : 'bi-envelope-open'"></i>
      {{ respondiendo ? "Responder" : "Mensaje" }}
    </header>

    <div class="cuerpo">
      <div class="quien">
        <Bandera :idioma="mensaje.idioma" />
        <div>
          <strong>{{ mensaje.nombre }}</strong>
          <span>{{ nombreIdioma(mensaje.idioma) }}, {{ fecha }}</span>
        </div>
      </div>

      <h2>{{ mensaje.asunto }}</h2>
      <p class="recibido">{{ mensaje.mensaje }}</p>

      <template v-if="!respondiendo && mensaje.estado === 0">
        <div class="programada">
          <i class="bi bi-clock" aria-hidden="true"></i>
          <span>{{ sale }}</span>
          <button type="button" :disabled="guardando" @click="guardar(2)">Cancelar envío</button>
        </div>
        <div>
          <span class="rotulo">Tu respuesta</span>
          <p class="recibido">{{ texto }}</p>
        </div>
        <div v-if="queVa.length">
          <span class="rotulo">Archivos que envías</span>
          <p class="recibido">{{ queVa.join(", ") }}</p>
        </div>
      </template>

      <template v-if="respondiendo">
        <div>
          <label for="textoRespuesta">Tu respuesta</label>
          <textarea
            id="textoRespuesta"
            ref="cuadro"
            v-model="texto"
            rows="4"
            :lang="codigoIdioma(mensaje.idioma)"
          ></textarea>
          <button
            v-if="editado"
            type="button"
            class="deshacer"
            @click="texto = predeterminado"
          >
            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Volver al mensaje
            predeterminado
          </button>
          <p v-else-if="!predeterminado" class="nota">
            No hay mensaje predeterminado en este idioma, escribe la respuesta.
          </p>
        </div>

        <div>
          <span class="rotulo">Archivos que envías</span>
          <div class="adjuntos">
            <button
              v-for="a in adjuntos"
              :key="a.tipo"
              type="button"
              :aria-pressed="incluye[a.tipo]"
              :disabled="!a.archivo && !incluye[a.tipo]"
              @click="incluye[a.tipo] = !incluye[a.tipo]"
            >
              <i aria-hidden="true" class="bi" :class="a.icono"></i>
              {{ a.nombre }}
              <i v-if="incluye[a.tipo]" aria-hidden="true" class="bi bi-check-circle-fill visto"></i>
            </button>
            <button type="button" class="adjuntar" @click="selector.click()">
              <i class="bi bi-paperclip" aria-hidden="true"></i> Adjuntar archivo
            </button>
          </div>
          <p v-if="faltantes" class="nota">
            Sin enlace en Archivos: {{ faltantes }}.
          </p>

          <ul v-if="lista.length" class="adjuntados">
            <li v-for="a in lista" :key="a.clave">
              <i class="bi bi-paperclip" aria-hidden="true"></i>
              <span>{{ a.nombre }}</span>
              <small>{{ peso(a.bytes) }}</small>
              <button type="button" :aria-label="`Quitar ${a.nombre}`" @click="a.quitar">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
              </button>
            </li>
          </ul>
          <input
            ref="selector"
            type="file"
            multiple
            hidden
            :accept="TIPOS"
            @change="adjuntar"
          />
          <p v-if="pesoTotal > MAXIMO" class="nota aviso" role="alert">
            Pesan {{ peso(pesoTotal) }} y el máximo es 15 MB. Envía los archivos
            grandes con un enlace.
          </p>
        </div>
      </template>
    </div>

    <!-- ya programada: se puede cambiar la hora, el texto o enviarla de una vez -->
    <footer v-if="!respondiendo && mensaje.estado === 0">
      <button type="button" class="accion-secundaria" @click="$emit('responder')">
        <i class="bi bi-pencil" aria-hidden="true"></i> Editar
      </button>
      <button type="button" class="accion-secundaria" :disabled="guardando" @click="elegirHora">
        <i class="bi bi-clock" aria-hidden="true"></i> Cambiar hora
      </button>
      <button type="button" class="accion-principal" :disabled="!listo" @click="guardar(0, true)">
        <i class="bi bi-send" aria-hidden="true"></i> Enviar ahora
      </button>
    </footer>
    <footer v-else>
      <button
        type="button"
        class="accion-secundaria revision"
        :disabled="guardando"
        @click="guardar(2)"
      >
        <i class="bi bi-search" aria-hidden="true"></i> Revisión manual
      </button>
      <button
        v-if="!respondiendo"
        type="button"
        class="accion-principal"
        @click="$emit('responder')"
      >
        <i class="bi bi-reply" aria-hidden="true"></i> Responder
      </button>
      <template v-else>
        <button type="button" class="accion-secundaria" :disabled="!listo" @click="elegirHora">
          <i class="bi bi-clock" aria-hidden="true"></i> Programar
        </button>
        <button
          type="button"
          class="accion-principal"
          :disabled="!listo"
          @click="guardar(0, true)"
        >
          <i class="bi bi-send" aria-hidden="true"></i> Enviar ahora
        </button>
      </template>
    </footer>

    <dialog ref="ventana" class="ventana" aria-labelledby="tituloProgramar" @click.self="ventana.close()">
      <form method="dialog" @submit.prevent="programar">
        <h2 id="tituloProgramar">¿Cuándo se envía a {{ mensaje.nombre }}?</h2>
        <label for="programarPara">Día y hora</label>
        <input
          id="programarPara"
          v-model="para"
          type="datetime-local"
          class="form-control"
          :min="local(new Date())"
          required
        />
        <div class="botones">
          <button type="button" class="accion-secundaria" @click="ventana.close()">Cancelar</button>
          <button type="submit" class="accion-principal" :disabled="!listo">
            <i class="bi bi-clock" aria-hidden="true"></i> Programar
          </button>
        </div>
      </form>
    </dialog>
  </article>
</template>

<script setup>
import { computed, nextTick, reactive, ref, shallowRef, watch } from "vue";
import Bandera from "./Bandera.vue";
import { codigoIdioma, nombreIdioma } from "@/idiomas";

const props = defineProps({
  mensaje: { type: Object, required: true },
  fecha: { type: String, default: "" },
  plantilla: { type: Object, default: null },
  archivos: { type: Object, required: true }, // { audio, video, ficha }
  sale: { type: String, default: "" }, // cuándo sale, si está programada
  respondiendo: Boolean,
  guardando: Boolean,
});
const emit = defineEmits(["volver", "responder", "guardar"]);

const predeterminado = computed(() =>
  [props.plantilla?.respuesta, props.plantilla?.despedida]
    .map((t) => (t || "").trim())
    .filter(Boolean)
    .join("\n\n"),
);

const texto = ref("");
const incluye = reactive({ audio: false, video: false, ficha: false });
const cuadro = ref(null);

const editado = computed(
  () => predeterminado.value && texto.value.trim() !== predeterminado.value,
);

const adjuntos = computed(() => [
  { tipo: "audio", nombre: "Audio", icono: "bi-music-note-beamed", archivo: props.archivos.audio },
  { tipo: "video", nombre: "Video", icono: "bi-camera-reels", archivo: props.archivos.video },
  { tipo: "ficha", nombre: "Rider", icono: "bi-file-earmark-text", archivo: props.archivos.ficha },
]);

const faltantes = computed(() =>
  adjuntos.value
    .filter((a) => !a.archivo)
    .map((a) => a.nombre.toLowerCase())
    .join(", "),
);
const incluyeFaltante = computed(() =>
  adjuntos.value.some((a) => incluye[a.tipo] && !a.archivo),
);

// archivos adjuntos: los ya guardados con la respuesta y los que se acaban de elegir
const MAXIMO = 15 * 1024 * 1024;
const TIPOS =
  ".pdf,.doc,.docx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.webp,.gif,.mp3,.wav,.flac,.m4a,.aif,.aiff,.mp4,.mov,.zip";
const selector = ref(null);
const guardados = ref([]);
const nuevos = shallowRef([]);

const lista = computed(() => [
  ...guardados.value.map((a) => ({
    clave: a.archivo,
    nombre: a.nombre,
    bytes: a.bytes,
    quitar: () =>
      (guardados.value = guardados.value.filter((x) => x !== a)),
  })),
  ...nuevos.value.map((f, i) => ({
    clave: `${f.name}-${f.size}-${i}`,
    nombre: f.name,
    bytes: f.size,
    quitar: () => (nuevos.value = nuevos.value.filter((x) => x !== f)),
  })),
]);
const queVa = computed(() => [
  ...adjuntos.value.filter((a) => incluye[a.tipo]).map((a) => a.nombre),
  ...lista.value.map((a) => a.nombre),
]);
const pesoTotal = computed(() =>
  lista.value.reduce((suma, a) => suma + a.bytes, 0),
);
const peso = (bytes) =>
  bytes < 1024 * 1024
    ? `${Math.max(1, Math.round(bytes / 1024))} KB`
    : `${(bytes / 1024 / 1024).toFixed(1)} MB`;

const adjuntar = (e) => {
  nuevos.value = [...nuevos.value, ...e.target.files];
  e.target.value = "";
};

const listo = computed(
  () =>
    !props.guardando &&
    texto.value.trim() &&
    !incluyeFaltante.value &&
    pesoTotal.value <= MAXIMO,
);

// día y hora de la respuesta: se propone la próxima hora en punto
const ventana = ref(null);
const para = ref("");
const local = (d) => new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
const elegirHora = () => {
  const d = new Date(Date.now() + 5 * 60000);
  d.setHours(d.getHours() + 1, 0, 0, 0);
  const suya = (props.mensaje.programada_para || "").replace(" ", "T").slice(0, 16);
  para.value = suya > local(new Date()) ? suya : local(d);
  ventana.value.showModal();
};
const programar = () => {
  ventana.value.close();
  guardar(0);
};

// el cuadro crece con el texto
const ajustar = () =>
  nextTick(() => {
    if (!cuadro.value) return;
    cuadro.value.style.height = "auto";
    cuadro.value.style.height = `${cuadro.value.scrollHeight + 4}px`;
  });

watch(
  () => props.mensaje.id,
  () => {
    ventana.value?.close();
    texto.value = props.mensaje.respuesta_editada || predeterminado.value;
    incluye.audio = props.mensaje.inc_audio == 1;
    incluye.video = props.mensaje.inc_video == 1;
    incluye.ficha = props.mensaje.inc_ficha == 1;
    guardados.value = JSON.parse(props.mensaje.adjuntos || "[]");
    nuevos.value = [];
  },
  { immediate: true },
);
watch([texto, () => props.respondiendo], ajustar, { immediate: true });

const guardar = (estado, ahora = false) => {
  const datos = {
    id_respuesta: props.mensaje.id,
    estado,
    ahora,
    programada_para: estado === 0 && !ahora ? para.value : "",
    audio: Number(incluye.audio),
    video: Number(incluye.video),
    ficha: Number(incluye.ficha),
    // si no se cambió, se usa la plantilla al enviar
    respuesta:
      texto.value.trim() === predeterminado.value ? "" : texto.value.trim(),
    adjuntos: guardados.value.map((a) => a.archivo),
  };
  emit("guardar", datos, nuevos.value);
};
</script>

<style scoped>
.mensaje-abierto {
  display: flex;
  flex-direction: column;
  background: white;
  color: var(--tinta-echo);
}

.cuerpo {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-height: 0;
  padding: 20px 24px;
  overflow-y: auto;
}

.quien {
  display: flex;
  align-items: center;
  gap: 12px;
}

.quien strong {
  display: block;
  font-size: 1.1rem;
}

.quien span,
.nota {
  color: var(--medium-echo);
}

h2 {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 600;
}

.recibido {
  margin: 0;
  overflow-wrap: anywhere;
  white-space: pre-line;
}

.programada {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0;
  padding: 12px 14px;
  border: 1px solid var(--accion-echo);
  border-radius: 12px;
  font-weight: 600;
}

label,
.rotulo {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
}

textarea {
  display: block;
  width: 100%;
  padding: 14px;
  border: 1px solid var(--borde-campo-echo);
  border-radius: 12px;
  background: white;
  color: var(--tinta-echo);
  font-size: 1rem;
  line-height: 1.5;
  resize: none;
  overflow: hidden;
}

textarea:focus {
  border-color: var(--dark-echo);
  outline: 3px solid rgba(227, 178, 60, 0.45);
}

.deshacer {
  min-height: 44px;
  padding: 0;
  border: 0;
  background: none;
  color: var(--dark-echo);
  font-weight: 600;
}

.nota {
  margin: 8px 0 0;
}

.adjuntos {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.adjuntos button {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  min-height: 78px;
  border: 1.5px solid var(--linea-echo);
  border-radius: 12px;
  background: white;
  color: var(--tinta-echo);
  font-weight: 600;
}

.adjuntos i {
  font-size: 1.5rem;
  line-height: 1;
}

.adjuntos button[aria-pressed="true"] {
  border-color: var(--dark-echo);
  background: var(--dark-echo);
  color: white;
}

.adjuntos .visto {
  position: absolute;
  top: 7px;
  right: 7px;
  color: var(--accion-echo);
  font-size: 1.05rem;
}

.adjuntados {
  margin: 14px 0 0;
  padding: 0;
  list-style: none;
}

.adjuntados li {
  display: flex;
  align-items: center;
  gap: 10px;
  border-bottom: 1px solid var(--linea-echo);
}

.adjuntados span {
  flex: 1;
  min-width: 0;
  overflow-wrap: anywhere;
}

.adjuntados small {
  flex: none;
  color: var(--medium-echo);
  font-size: 0.95rem;
}

.adjuntados button {
  width: 44px;
  height: 44px;
  border: 0;
  background: none;
  color: var(--tinta-echo);
}

.adjuntos .adjuntar {
  grid-column: 1 / -1;
  flex-direction: row;
  gap: 8px;
  min-height: 48px;
  color: var(--dark-echo);
}

.adjuntos .adjuntar i {
  font-size: 1.2rem;
}

.aviso {
  color: var(--cta-echo);
  font-weight: 600;
}

footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 12px 24px;
  border-top: 1px solid var(--linea-echo);
}

.programada span {
  flex: 1;
}

.programada button {
  flex: none;
  min-height: 32px;
  padding: 0 4px;
  border: 0;
  background: none;
  color: inherit;
  font-weight: 500;
  text-decoration: underline;
}

.ventana {
  width: min(420px, calc(100vw - 32px));
  margin: auto;
  padding: 24px;
  border: 1px solid rgb(255 255 255 / 0.18);
  border-radius: 18px;
  background: #152838;
  color: white;
}

.ventana::backdrop {
  background: rgb(6 14 20 / 0.7);
}

.ventana h2 {
  margin-bottom: 18px;
}

.ventana .botones {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 22px;
}

button:focus-visible {
  outline: 3px solid var(--accion-echo);
  outline-offset: 2px;
}

/* tablet y computador: archivos en una sola línea */
@media (min-width: 576px) {
  .adjuntos {
    display: flex;
    flex-wrap: wrap;
  }

  .adjuntos button,
  .adjuntos .adjuntar {
    flex-direction: row;
    gap: 8px;
    min-height: 40px;
    padding: 0 14px;
    border-width: 1px;
    border-radius: 8px;
    font-weight: 500;
  }

  .adjuntos i,
  .adjuntos .adjuntar i {
    font-size: 1.1rem;
  }

  .adjuntos .visto {
    position: static;
    font-size: 1rem;
  }

  .adjuntos .adjuntar {
    border-color: transparent;
    background: none;
    font-weight: 600;
  }

  .adjuntos .adjuntar:hover {
    background: var(--fondo-echo);
  }
}

/* celular y tablet: el mensaje ocupa toda la pantalla */
@media (max-width: 991px) {
  .mensaje-abierto {
    position: fixed;
    inset: 0;
    z-index: 1040;
    height: 100dvh;
  }

  .cuerpo {
    padding: 16px;
  }

  .respondiendo h2 {
    display: none;
  }

  .respondiendo .recibido {
    color: var(--medium-echo);
  }

  footer {
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
  }

  footer button {
    flex: 1 1 0;
    padding: 0 6px;
  }

  .respondiendo .revision {
    display: none;
  }
}
</style>
