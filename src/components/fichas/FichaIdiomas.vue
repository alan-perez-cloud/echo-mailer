<template>
  <div class="panel angosto">
    <div class="zona">
      <div class="original">
        <Bandera :idioma="original.idioma" />
        <div>
          <strong>{{ nombreIdioma(original.idioma) }}, el original</strong>
          <span>{{ original.datos.nombre }}</span>
        </div>
      </div>
      <h2>Crear copias en</h2>
      <div class="opciones">
        <button
          v-for="i in otros"
          :key="i.codigo"
          type="button"
          :aria-pressed="elegidos.includes(i.codigo)"
          :disabled="creando"
          @click="cambiar(i.codigo)"
        >
          <Bandera :idioma="i.codigo" />
          <span>{{ i.nombre }}</span>
          <span v-if="actual === i.codigo" class="ondas" aria-hidden="true"><i></i><i></i></span>
          <i
            v-else-if="elegidos.includes(i.codigo) && (!creando || listos.includes(i.codigo))"
            class="bi bi-check-circle-fill"
            aria-hidden="true"
          ></i>
        </button>
      </div>
    </div>
    <footer>
      <p v-if="fallo" class="aviso" role="alert">{{ fallo }}</p>
      <button type="button" class="accion-principal" :disabled="creando || !elegidos.length" @click="crear">
        <i class="bi bi-magic" aria-hidden="true"></i> {{ textoBoton }}
      </button>
    </footer>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from "vue";
import { pedirFicha } from "@/fichas";
import { listaIdiomas, nombreIdioma } from "@/idiomas";
import Bandera from "../Bandera.vue";

const props = defineProps({
  campana: { type: String, required: true },
  original: { type: Object, required: true },
  copias: { type: Array, required: true },
});
const emit = defineEmits(["listo"]);

const otros = listaIdiomas.filter((i) => i.codigo !== props.original.idioma);
const elegidos = ref((props.copias.length ? props.copias.map((c) => c.idioma) : otros.map((i) => i.codigo)));
const cambiar = (codigo) => {
  elegidos.value = elegidos.value.includes(codigo)
    ? elegidos.value.filter((c) => c !== codigo)
    : [...elegidos.value, codigo];
};

const creando = ref(false);
const actual = ref("");
const listos = ref([]);
const espera = ref(0);
const fallo = ref("");
let sigue = true;
onBeforeUnmount(() => (sigue = false));

const textoBoton = computed(() => {
  if (espera.value) return `Groq pide esperar ${espera.value} s`;
  if (actual.value) return `Creando en ${nombreIdioma(actual.value).toLowerCase()}...`;
  const n = elegidos.value.length;
  return n === 1 ? "Crear 1 ficha" : `Crear ${n} fichas`;
});

const segundo = () => new Promise((r) => setTimeout(r, 1000));

const traducir = async (idioma) => {
  for (let intento = 0; intento < 6; intento++) {
    const r = await pedirFicha(props.campana, "traducir", { idioma });
    if (!r.espera) return;
    if (r.espera > 120) throw new Error("Se terminó el cupo gratis de Groq por hoy. Vuelve a intentarlo más tarde");
    for (espera.value = r.espera + 1; espera.value > 0 && sigue; espera.value--) await segundo();
    if (!sigue) return;
  }
  throw new Error("Groq está ocupado. Vuelve a intentarlo en unos minutos");
};

// de una en una: el cupo gratis no alcanza para todas a la vez
const crear = async () => {
  creando.value = true;
  fallo.value = "";
  listos.value = [];
  try {
    await pedirFicha(props.campana, "idiomas", { idiomas: elegidos.value });
    for (const { codigo } of otros.filter((i) => elegidos.value.includes(i.codigo))) {
      actual.value = codigo;
      await traducir(codigo);
      if (!sigue) return;
      listos.value.push(codigo);
    }
    emit("listo");
  } catch (error) {
    fallo.value = `${actual.value ? `${nombreIdioma(actual.value)}: ` : ""}${error.message}`;
  } finally {
    creando.value = false;
    actual.value = "";
    espera.value = 0;
  }
};
</script>

<style scoped>
.zona {
  padding: 26px 28px;
}

.original {
  display: flex;
  align-items: center;
  gap: 12px;
}

.original strong,
.original span {
  display: block;
}

.original strong {
  font-size: 1.15rem;
}

.original span {
  color: var(--texto-suave);
}

h2 {
  margin: 20px 0 14px;
  font-size: 1.12rem;
  font-weight: 500;
}

.opciones {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 12px;
}

.opciones button {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 56px;
  padding: 0 16px;
  border: 1px solid var(--borde);
  border-radius: 14px;
  background: transparent;
  color: var(--texto);
  font-size: 1.06rem;
  font-weight: 600;
  text-align: left;
}

.opciones button > span:first-of-type {
  flex: 1;
}

.opciones button[aria-pressed="true"] {
  border-color: var(--activo);
  background: var(--activo);
  color: var(--sobre-activo);
}

.opciones .bi {
  color: #1f7a50;
  font-size: 1.25rem;
}

.ondas {
  position: relative;
  width: 20px;
  height: 20px;
}

.ondas i {
  position: absolute;
  inset: 0;
  border: 2px solid #a87a14;
  border-radius: 50%;
  animation: onda 1.4s ease-out infinite;
}

.ondas i + i {
  animation-delay: 0.7s;
}

@keyframes onda {
  from {
    transform: scale(0.2);
    opacity: 1;
  }

  to {
    transform: scale(1.1);
    opacity: 0;
  }
}

@media (max-width: 991px) {
  .zona {
    padding: 20px 16px;
  }
}

@media (max-width: 575px) {
  .opciones {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (prefers-reduced-motion: reduce) {
  .ondas i {
    animation: none;
  }
}
</style>
