<template>
  <p class="estado-cuenta" :class="estado.clase" role="status">
    <i class="bi" :class="estado.icono" aria-hidden="true"></i> {{ estado.texto }}
  </p>
</template>

<script setup>
import { computed } from "vue";
import { ultimaPrueba } from "@/cuentas";

const props = defineProps({ cuenta: { type: Object, default: null } });
const estado = computed(() => ultimaPrueba(props.cuenta));
</script>

<style scoped>
.estado-cuenta {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0;
  color: var(--texto-suave);
  font-size: 0.95rem;
}

.bien {
  color: var(--verde-claro);
}

.mal {
  color: var(--rojo-claro);
}
</style>
