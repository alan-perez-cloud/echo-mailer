<template>
  <div class="usuario">
    <h1>Mi usuario</h1>
    <form v-if="cargado" @submit.prevent="guardar">
      <div class="campos">
        <div>
          <label for="u-nombre">Usuario</label>
          <input id="u-nombre" v-model.trim="d.usuario" class="form-control" autocomplete="username" autocapitalize="none" minlength="3" maxlength="60" required />
        </div>
        <div>
          <label for="u-correo">Correo</label>
          <input id="u-correo" v-model.trim="d.correo" type="email" class="form-control" autocomplete="one-time-code" />
        </div>
        <div>
          <label for="u-nueva">Contraseña nueva</label>
          <input id="u-nueva" v-model="d.clave" type="password" class="form-control" autocomplete="new-password" minlength="10" placeholder="Vacía: se queda la que tienes" />
        </div>
        <div>
          <label for="u-otra">Repite la contraseña nueva</label>
          <input id="u-otra" v-model="otra" type="password" class="form-control" autocomplete="new-password" :disabled="!d.clave" />
        </div>
        <div class="actual">
          <label for="u-actual">Contraseña actual, para confirmar que eres tú</label>
          <input id="u-actual" v-model="d.actual" type="password" class="form-control" autocomplete="current-password" required />
        </div>
      </div>
      <footer>
        <p v-if="mensaje" :class="{ aviso: mal }" role="status">{{ mensaje }}</p>
        <button type="submit" class="accion-principal" :disabled="guardando || !d.actual">
          <i class="bi bi-check-lg" aria-hidden="true"></i> {{ guardando ? "Guardando..." : "Guardar" }}
        </button>
      </footer>
    </form>
    <p v-else-if="mensaje" class="aviso" role="alert">{{ mensaje }}</p>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { pedir } from "@/sesion";

const d = reactive({ usuario: "", correo: "", clave: "", actual: "" });
const otra = ref("");
const cargado = ref(false);
const guardando = ref(false);
const mensaje = ref("");
const mal = ref(false);

const decir = (texto, esMalo = false) => {
  mensaje.value = texto;
  mal.value = esMalo;
};

onMounted(async () => {
  try {
    const { usuario, correo } = await pedir("auth/usuario.php");
    Object.assign(d, { usuario, correo: correo || "" });
    cargado.value = true;
  } catch (error) {
    decir(error.message, true);
  }
});

const guardar = async () => {
  if (d.clave && d.clave !== otra.value) return decir("Las dos contraseñas nuevas no son iguales", true);
  guardando.value = true;
  try {
    await pedir("auth/usuario.php", d);
    decir(d.clave ? "Guardado. En tus otros equipos tendrás que volver a entrar" : "Guardado");
    Object.assign(d, { clave: "", actual: "" });
    otra.value = "";
  } catch (error) {
    decir(error.message, true);
  } finally {
    guardando.value = false;
  }
};
</script>

<style scoped>
.usuario {
  max-width: 820px;
  margin: 0 auto;
  padding: 0 12px 24px;
}

h1 {
  margin: 6px 0 20px;
}

form {
  border: 1px solid var(--linea);
  border-radius: 18px;
  background: var(--panel);
  box-shadow: var(--sombra);
}

.campos {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px 24px;
  padding: 24px 28px;
}

label {
  display: block;
  margin-bottom: 7px;
}

.actual {
  grid-column: 1 / -1;
  padding-top: 20px;
  border-top: 1px solid var(--linea);
}

footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 16px;
  padding: 16px 28px;
  border-top: 1px solid var(--linea);
}

footer p {
  flex: 1;
  margin: 0;
  color: var(--verde-claro);
}

.accion-principal {
  display: inline-flex;
}

.accion-principal:disabled {
  opacity: 0.55;
}

@media (max-width: 767px) {
  .campos {
    grid-template-columns: 1fr;
    padding: 20px 16px;
  }

  footer {
    flex-direction: column;
    align-items: stretch;
    padding: 16px;
  }
}
</style>
