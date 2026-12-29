<template>
  <div class="vista">
    <div v-if="tipo === 'audio' && directo && !fallo" class="audio">
      <button type="button" :aria-label="sonando ? 'Pausar' : 'Escuchar'" @click="alternar">
        <i class="bi" :class="sonando ? 'bi-pause-fill' : 'bi-play-fill'" aria-hidden="true"></i>
      </button>
      <input
        type="range"
        min="0"
        :max="duracion || 1"
        step="0.1"
        :value="ahora"
        :style="{ '--va': `${duracion ? (ahora / duracion) * 100 : 0}%` }"
        aria-label="Posición"
        @input="medio.currentTime = $event.target.value"
      />
      <span>{{ reloj(ahora) }} / {{ reloj(duracion) }}</span>
      <audio
        ref="medio"
        :src="url"
        preload="metadata"
        @loadedmetadata="duracion = $event.target.duration"
        @timeupdate="ahora = $event.target.currentTime"
        @play="sonar"
        @pause="sonando = false"
        @ended="sonando = false"
        @error="fallo = true"
      ></audio>
    </div>

    <video
      v-else-if="tipo === 'video' && directo && !fallo"
      ref="medio"
      :src="url"
      :poster="imagen || undefined"
      controls
      preload="metadata"
      @loadedmetadata="duracion = $event.target.duration"
      @play="sonar"
      @error="fallo = true"
    ></video>

    <a v-else-if="tipo === 'video' && imagen" :href="url" target="_blank" rel="noopener" class="de-fuera">
      <img :src="imagen" alt="Ver el video" />
      <i class="bi bi-play-circle-fill" aria-hidden="true"></i>
    </a>

    <div class="dato">
      <strong>{{ nombre }}</strong>
      <span>{{ [tipo !== 'audio' && duracion && reloj(duracion), detalle].filter(Boolean).join(", ") }}</span>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from "vue";
import { reloj } from "@/subida";

const props = defineProps({
  tipo: { type: String, required: true },
  url: { type: String, required: true },
  nombre: { type: String, required: true },
  detalle: { type: String, default: "" },
  imagen: { type: String, default: "" },
  directo: Boolean, // el enlace es el archivo mismo, no una página
});

const medio = ref(null);
const duracion = ref(0);
const ahora = ref(0);
const sonando = ref(false);
const fallo = ref(false);

watch(() => props.url, () => {
  duracion.value = 0;
  ahora.value = 0;
  sonando.value = false;
  fallo.value = false;
});

const alternar = () => (sonando.value ? medio.value.pause() : medio.value.play());

// que no suenen dos a la vez
const sonar = () => {
  sonando.value = true;
  document.querySelectorAll("audio, video").forEach((m) => m !== medio.value && m.pause());
};
</script>

<style scoped>
.audio {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 10px;
}

.audio button {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 50%;
  background: var(--oro);
  color: #14212e;
  font-size: 1.5rem;
}

.audio input {
  flex: 1;
  min-width: 0;
  height: 6px;
  min-height: 0 !important;
  padding: 0;
  border: 0;
  border-radius: 99px;
  background: linear-gradient(90deg, var(--oro) var(--va), rgba(255, 255, 255, 0.18) var(--va));
  appearance: none;
  cursor: pointer;
}

.audio input::-webkit-slider-thumb {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: var(--oro-claro);
  appearance: none;
}

.audio input::-moz-range-thumb {
  width: 16px;
  height: 16px;
  border: 0;
  border-radius: 50%;
  background: var(--oro-claro);
}

.audio span {
  flex: none;
  color: var(--texto-suave);
  font-variant-numeric: tabular-nums;
}

video,
.de-fuera,
.de-fuera img {
  display: block;
  width: 100%;
  max-height: 230px;
  border-radius: 10px;
  background: #0b151e;
  object-fit: contain;
  color-scheme: dark;
}

video,
.de-fuera {
  position: relative;
  margin-bottom: 10px;
}

.de-fuera i {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  color: white;
  font-size: 3rem;
}

.dato strong,
.dato span {
  display: block;
  overflow-wrap: anywhere;
}

.dato span {
  color: var(--texto-suave);
}
</style>
