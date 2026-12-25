<template>
  <article class="mensaje-abierto" :class="{ respondiendo }">
    <header class="barra-mensaje">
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
          </div>
          <p v-if="faltantes" class="nota">
            Sin enlace en Archivos: {{ faltantes }}.
          </p>
        </div>
      </template>
    </div>

    <footer>
      <button
        type="button"
        class="accion-secundaria"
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
        <i class="bi bi-reply" aria-hidden="true"></i>
        {{ mensaje.estado === 0 ? "Editar respuesta" : "Responder" }}
      </button>
      <button
        v-else
        type="button"
        class="accion-principal"
        :disabled="guardando || !texto.trim() || incluyeFaltante"
        @click="guardar(0)"
      >
        <i class="bi bi-send" aria-hidden="true"></i> Programar respuesta
      </button>
    </footer>
  </article>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from "vue";
import Bandera from "./Bandera.vue";
import { codigoIdioma, nombreIdioma } from "@/idiomas";

const props = defineProps({
  mensaje: { type: Object, required: true },
  fecha: { type: String, default: "" },
  plantilla: { type: Object, default: null },
  archivos: { type: Object, required: true }, // { audio, video, ficha }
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
    texto.value = props.mensaje.respuesta_editada || predeterminado.value;
    incluye.audio = props.mensaje.inc_audio == 1;
    incluye.video = props.mensaje.inc_video == 1;
    incluye.ficha = props.mensaje.inc_ficha == 1;
  },
  { immediate: true },
);
watch([texto, () => props.respondiendo], ajustar, { immediate: true });

const guardar = (estado) =>
  emit("guardar", {
    id_respuesta: props.mensaje.id,
    estado,
    audio: Number(incluye.audio),
    video: Number(incluye.video),
    ficha: Number(incluye.ficha),
    // si no se cambió, se usa la plantilla al enviar
    respuesta:
      texto.value.trim() === predeterminado.value ? "" : texto.value.trim(),
  });
</script>

<style scoped>
.mensaje-abierto {
  display: flex;
  flex-direction: column;
  background: white;
  color: var(--tinta-echo);
}

.barra-mensaje {
  display: none;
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
  max-width: 420px;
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

footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 12px 24px;
  border-top: 1px solid var(--linea-echo);
}

footer button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 48px;
  padding: 0 18px;
  border-radius: 10px;
  font-weight: 600;
}

.accion-secundaria {
  border: 1.5px solid var(--dark-echo);
  background: white;
  color: var(--dark-echo);
}

.accion-principal {
  border: 0;
  background: var(--accion-echo);
  color: var(--tinta-echo);
}

button:focus-visible {
  outline: 3px solid var(--accion-echo);
  outline-offset: 2px;
}

/* celular y tablet: el mensaje ocupa toda la pantalla */
@media (max-width: 991px) {
  .mensaje-abierto {
    position: fixed;
    inset: 0;
    z-index: 1040;
    height: 100dvh;
  }

  .barra-mensaje {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 60px;
    flex: none;
    padding: 0 8px;
    background: var(--dark-echo);
    color: white;
    font-size: 1.1rem;
    font-weight: 600;
  }

  .barra-mensaje > i {
    color: var(--accion-echo);
  }

  .barra-mensaje button {
    width: 44px;
    height: 44px;
    border: 0;
    background: none;
    color: white;
    font-size: 1.3rem;
  }

  .cuerpo {
    padding: 16px;
  }

  .adjuntos {
    max-width: none;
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

  .respondiendo .accion-secundaria {
    display: none;
  }
}
</style>
