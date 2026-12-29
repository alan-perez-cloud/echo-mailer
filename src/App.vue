<template>
  <!-- la hoja que se convierte en PDF va sin menú -->
  <router-view v-if="$route.meta.sola" />
  <template v-else>
  <HeaderVue />

  <div class="container-fluid mt-4">
    <router-view /> 

<!-- <Footer /> -->
  </div>
  </template>
</template>

<script setup>
import HeaderVue from "./components/Header.vue"
import Footer from "./components/Footer.vue";


</script>

<style scoped>


</style>
