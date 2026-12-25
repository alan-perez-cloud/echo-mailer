<template>
  <img v-if="banderaIdioma(idioma)" class="bandera" :src="banderaIdioma(idioma)" alt="" />
</template>

<script setup>
import { banderaIdioma } from "@/idiomas";

defineProps({ idioma: { type: String, default: "" } });
</script>

<style scoped>
.bandera {
  flex: none;
  width: 24px;
  height: 18px;
  border-radius: 3px;
  box-shadow: 0 0 0 1px var(--linea-echo);
}
</style>
