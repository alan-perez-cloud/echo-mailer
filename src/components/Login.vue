<template>
  <main class="entrada">
    <form @submit.prevent="entrar">
      <div class="marca" aria-label="ECHO">
        <i></i><i></i><i></i>
        <span aria-hidden="true">ECHO</span>
      </div>

      <template v-if="estado">
        <p v-if="primeraVez && !estado.puedeCrear" class="nota">
          Todavía no hay usuario. Créalo desde el servidor con
          <code>php api/auth/crear_usuario.php</code>
        </p>
        <template v-else>
          <p v-if="primeraVez" class="nota">Es la primera vez. Crea tu usuario para que solo tú puedas entrar.</p>
          <div>
            <label for="l-usuario">Usuario</label>
            <input id="l-usuario" ref="primero" v-model.trim="usuario" class="form-control" autocomplete="username" autocapitalize="none" required />
          </div>
          <div v-if="primeraVez">
            <label for="l-correo">Correo</label>
            <input id="l-correo" v-model.trim="correo" type="email" class="form-control" autocomplete="email" required />
          </div>
          <div>
            <label for="l-clave">Contraseña</label>
            <div class="clave">
              <input
                id="l-clave"
                v-model="clave"
                :type="ver ? 'text' : 'password'"
                class="form-control"
                :autocomplete="primeraVez ? 'new-password' : 'current-password'"
                :minlength="primeraVez ? 10 : undefined"
                required
              />
              <button type="button" :aria-label="ver ? 'Ocultar contraseña' : 'Ver contraseña'" @click="ver = !ver">
                <i class="bi" :class="ver ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
              </button>
            </div>
            <small v-if="primeraVez">Al menos 10 caracteres.</small>
          </div>
          <p v-if="fallo" class="aviso" role="alert">{{ fallo }}</p>
          <button type="submit" class="accion-principal" :disabled="entrando">
            {{ entrando ? "Entrando..." : primeraVez ? "Crear y entrar" : "Entrar" }}
          </button>
        </template>
      </template>
      <template v-else-if="fallo">
        <p class="aviso" role="alert">{{ fallo }}</p>
        <button type="button" class="accion-principal" @click="mirar">Volver a intentar</button>
      </template>
    </form>
  </main>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { guardarSesion, pedir } from "@/sesion";

const route = useRoute();
const router = useRouter();

const estado = ref(null);
const primeraVez = computed(() => estado.value && !estado.value.hayUsuario);
const usuario = ref("");
const correo = ref("");
const clave = ref("");
const ver = ref(false);
const fallo = ref("");
const entrando = ref(false);
const primero = ref(null);

const mirar = async () => {
  fallo.value = "";
  try {
    estado.value = await pedir("auth/login.php");
    await nextTick();
    primero.value?.focus();
  } catch (error) {
    fallo.value = error.message;
  }
};
onMounted(mirar);

const entrar = async () => {
  entrando.value = true;
  fallo.value = "";
  try {
    const { llave } = await pedir("auth/login.php", {
      accion: primeraVez.value ? "crear" : "entrar",
      usuario: usuario.value,
      correo: correo.value,
      clave: clave.value,
    });
    guardarSesion(llave);
    // solo a una página del panel, nunca a otra dirección
    const vuelve = String(route.query.vuelve || "/");
    router.replace(/^\/(?!\/)/.test(vuelve) ? vuelve : "/");
  } catch (error) {
    fallo.value = error.message;
    clave.value = "";
  } finally {
    entrando.value = false;
  }
};
</script>

<style scoped>
.entrada {
  display: grid;
  place-items: center;
  min-height: calc(100dvh - 70px);
  margin-top: -35px;
  padding: 24px 16px;
}

form {
  display: flex;
  flex-direction: column;
  gap: 18px;
  width: min(100%, 400px);
}

/* el logo suena: tres ecos que se abren y se apagan */
.marca {
  position: relative;
  display: grid;
  place-items: center;
  height: 190px;
  margin-bottom: 4px;
}

#app .marca span {
  color: #ecf0f1;
  font-family: Ranchers, sans-serif;
  font-size: 5rem;
  letter-spacing: 0.1em;
  text-indent: 0.1em;
  line-height: 1;
  text-shadow: 4px 4px 0 var(--eco-1), 9px 9px 0 var(--eco-2), 0 14px 24px rgba(0, 0, 0, 0.45);
}

.marca i {
  position: absolute;
  width: 190px;
  aspect-ratio: 1;
  border: 2px solid var(--oro);
  border-radius: 50%;
  opacity: 0;
  animation: eco 5s ease-out infinite;
}

.marca i:nth-child(2) {
  animation-delay: 1.6s;
}

.marca i:nth-child(3) {
  animation-delay: 3.2s;
}

@keyframes eco {
  0% {
    transform: scale(0.55);
    opacity: 0;
  }

  25% {
    opacity: 0.4;
  }

  100% {
    transform: scale(2);
    opacity: 0;
  }
}

label {
  display: block;
  margin-bottom: 7px;
}

.form-control {
  min-height: 48px !important;
  font-size: 1.05rem;
}

.clave {
  position: relative;
}

.clave input {
  padding-right: 52px;
}

.clave button {
  position: absolute;
  inset: 0 2px 0 auto;
  width: 48px;
  border: 0;
  background: none;
  color: var(--texto-suave);
  font-size: 1.15rem;
}

.nota,
.aviso {
  margin: 0;
}

code {
  color: var(--oro-claro);
}

#app .accion-principal {
  width: 100%;
  min-height: 48px !important;
  margin-top: 4px;
  font-size: 1.05rem;
}

.accion-principal:disabled {
  opacity: 0.6;
}

@media (prefers-reduced-motion: reduce) {
  .marca i {
    animation: none;
    opacity: 0.18;
  }

  .marca i:nth-child(2) {
    transform: scale(1.35);
  }

  .marca i:nth-child(3) {
    transform: scale(1.7);
    opacity: 0.1;
  }
}
</style>
