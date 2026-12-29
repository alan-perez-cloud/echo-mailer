<template>
  <div v-if="datos" class="ficha-pdf">
    <FichaHoja :datos="datos" :idioma="idioma" @ajuste="cabe = $event.cabe" />
  </div>
</template>

<script setup>
import { nextTick, onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import { pedirFicha, traducida, urlFoto } from "@/fichas";
import FichaHoja from "./FichaHoja.vue";

const { campana, idioma } = useRoute().params;
const datos = ref(null);
const cabe = ref(false);

const espera = (ms) => new Promise((r) => setTimeout(r, ms));

onMounted(async () => {
  document.documentElement.classList.add("hoja-pdf");
  const fichas = await pedirFicha(campana);
  const original = fichas.find((f) => f.original);
  const copia = fichas.find((f) => f.idioma === idioma);
  if (!original || !copia) return;
  const d = copia.original ? original.datos : traducida(original.datos, copia.datos);
  if (d.foto) {
    const foto = new Image();
    foto.src = urlFoto(d.foto);
    await foto.decode();
  }
  datos.value = d;
  await nextTick();
  await espera(1500);
  await document.fonts.ready;
  await espera(500);
  if (!cabe.value) return;
  document.title = d.nombre;
  // con esta señal el servidor sabe que la hoja está completa
  document.documentElement.dataset.lista = "1";
});
</script>

<style>
@page ficha {
  size: 794px 1123px;
  margin: 0;
}

.hoja-pdf,
.hoja-pdf body,
.hoja-pdf #app {
  /* un poco más que la hoja, para que no quede un borde blanco */
  width: 796px;
  min-width: 0;
  max-width: none;
  min-height: 0;
  margin: 0;
  padding: 0;
  overflow: hidden;
}

.hoja-pdf #app {
  display: block !important;
  page: ficha;
  height: 1122.5px;
}

.hoja-pdf .marco {
  border-radius: 0;
  box-shadow: none;
}
</style>
