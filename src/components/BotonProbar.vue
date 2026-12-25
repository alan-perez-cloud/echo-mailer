<template>
  <button
    type="button"
    class="chico boton-probar"
    :class="estado"
    :disabled="estado !== ''"
    :aria-busy="estado === 'probando'"
    @click="empezar"
  >
    <span v-if="estado === 'probando'" class="ondas" aria-hidden="true"><i></i><i></i></span>
    <i v-else class="bi" :class="iconos[estado]" aria-hidden="true"></i>
    {{ textos[estado] || texto }}
  </button>
</template>

<script setup>
import { onUnmounted, ref } from "vue";

const props = defineProps({
  // hace la prueba y devuelve si salió bien
  probar: { type: Function, required: true },
  texto: { type: String, default: "Probar" },
});

const iconos = { "": "bi-broadcast", bien: "bi-check-lg", mal: "bi-exclamation-lg" };
const textos = { probando: "Probando...", bien: "Todo listo", mal: "Falló" };
const estado = ref("");
let reloj;

// mientras prueba no se puede volver a pulsar; el resultado se ve un momento y el botón vuelve
const empezar = async () => {
  estado.value = "probando";
  const bien = await props.probar().catch(() => false);
  estado.value = bien ? "bien" : "mal";
  reloj = setTimeout(() => (estado.value = ""), 2500);
};
onUnmounted(() => clearTimeout(reloj));
</script>

<style scoped>
#app button.boton-probar.chico {
  --tono: var(--oro);
  position: relative;
  min-width: 104px;
  justify-content: center;
  overflow: hidden;
  border-color: color-mix(in srgb, var(--tono) 60%, transparent);
  transition:
    background 0.25s,
    border-color 0.25s;
}

#app button.boton-probar.chico:hover:not(:disabled) {
  background: color-mix(in srgb, var(--tono) 18%, transparent);
}

/* ocupado no es apagado: conserva su color */
#app button.boton-probar.chico:disabled {
  opacity: 1;
  cursor: progress;
  background: color-mix(in srgb, var(--tono) 16%, transparent);
}

#app .bien {
  --tono: var(--verde-claro);
}

#app .mal {
  --tono: var(--rojo-claro);
}

#app .bien,
#app .mal,
#app button.boton-probar.chico > .bi {
  color: var(--tono);
}

/* una luz que cruza el botón */
.probando::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(100deg, transparent 30%, rgba(233, 189, 79, 0.35), transparent 70%);
  animation: luz 1.6s ease-in-out infinite;
}

/* un punto que emite ondas, como un eco */
.ondas {
  position: relative;
  flex: none;
  width: 16px;
  height: 16px;
}

.ondas::before {
  content: "";
  position: absolute;
  inset: 5px;
  border-radius: 50%;
  background: var(--oro-claro);
}

.ondas i {
  position: absolute;
  inset: 0;
  border: 1.5px solid var(--oro-claro);
  border-radius: 50%;
  animation: onda 1.6s ease-out infinite;
}

.ondas i + i {
  animation-delay: 0.8s;
}

@keyframes onda {
  from {
    transform: scale(0.3);
    opacity: 1;
  }
  to {
    transform: scale(1.25);
    opacity: 0;
  }
}

@keyframes luz {
  from {
    transform: translateX(-100%);
  }
  to {
    transform: translateX(100%);
  }
}

@media (prefers-reduced-motion: reduce) {
  .probando::after,
  .ondas i {
    animation: none;
  }

  .probando::after {
    display: none;
  }
}
</style>
