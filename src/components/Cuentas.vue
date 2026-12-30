<template>
  <div class="archivos">
    <section class="lista-archivos">
      <button type="button" class="chico volver" @click="volver">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver
      </button>
      <div class="lanzamiento">
        <h1>Cuentas de envío</h1>
        <button type="button" class="accion-principal" @click="abrir()">
          <i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar cuenta
        </button>
      </div>

      <ul v-if="cuentas.length">
        <li v-for="c in cuentas" :key="c.id">
          <i class="bi bi-envelope-at" aria-hidden="true"></i>
          <div class="datos">
            <strong>{{ c.sender_name }}</strong>
            <span>{{ c.email }}</span>
          </div>
          <EstadoCuenta :cuenta="c" />
          <BotonProbar :probar="() => probarGuardada(c)" />
          <button type="button" :aria-label="`Editar ${c.sender_name}`" @click="abrir(c)">
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
          <button
            type="button"
            class="borrar"
            :aria-label="`Borrar ${c.sender_name}`"
            @click="pedirBorrar(c)"
          >
            <i class="bi bi-trash3" aria-hidden="true"></i>
          </button>
        </li>
      </ul>
      <p v-else class="sin-archivos">
        <i class="bi bi-envelope-at" aria-hidden="true"></i>
        Todavía no hay cuentas de envío.
      </p>
    </section>

    <form v-if="route.query.ver && cuenta" class="formulario" @submit.prevent="guardar">
      <header class="barra-volver">
        <button type="button" aria-label="Volver" @click="router.back()">
          <i class="bi bi-arrow-left" aria-hidden="true"></i>
        </button>
        <i class="bi bi-envelope-at" aria-hidden="true"></i> {{ titulo }}
      </header>

      <div class="campos">
        <h2>{{ titulo }}</h2>
        <!-- "one-time-code" evita que el navegador sugiera datos guardados: a Brave se le caía todo al hacerlo -->
        <div>
          <label class="rotulo" for="nombre">Nombre que ven los medios</label>
          <input id="nombre" v-model="cuenta.sender_name" class="form-control" autocomplete="one-time-code" maxlength="100" required />
        </div>
        <div>
          <label class="rotulo" for="correo">Correo</label>
          <input id="correo" v-model="cuenta.email" type="email" class="form-control" autocomplete="one-time-code" required />
        </div>
        <div>
          <label class="rotulo" for="clave">Contraseña</label>
          <input
            id="clave"
            v-model="cuenta.password"
            type="password"
            class="form-control"
            autocomplete="new-password"
            :required="!cuenta.id"
            :placeholder="cuenta.id ? 'Vacía: se queda la guardada' : ''"
          />
          <p v-if="proveedor === 'gmail'" class="nota">
            Gmail pide una contraseña de aplicación, no la de tu correo.
          </p>
        </div>
        <div>
          <label class="rotulo" for="proveedor">Servicio de correo</label>
          <select id="proveedor" v-model="proveedor" class="form-select">
            <option v-for="(p, clave) in proveedores" :key="clave" :value="clave">
              {{ p.nombre }}
            </option>
          </select>
        </div>
        <div class="par">
          <div>
            <label class="rotulo" for="smtp">Servidor de envío (SMTP)</label>
            <input id="smtp" v-model="cuenta.smtp_host" class="form-control" autocomplete="one-time-code" required />
          </div>
          <div>
            <label class="rotulo" for="smtp-puerto">Puerto</label>
            <input id="smtp-puerto" v-model="cuenta.smtp_port" type="number" class="form-control" autocomplete="one-time-code" required />
          </div>
        </div>
        <div>
          <label class="rotulo" for="cifrado">Seguridad del envío</label>
          <select id="cifrado" v-model="cuenta.encryption" class="form-select">
            <option value="tls">TLS, casi siempre puerto 587</option>
            <option value="ssl">SSL, casi siempre puerto 465</option>
          </select>
        </div>
        <div class="par">
          <div>
            <label class="rotulo" for="imap">Servidor de lectura (IMAP)</label>
            <input id="imap" v-model="cuenta.imap_host" class="form-control" autocomplete="one-time-code" required />
          </div>
          <div>
            <label class="rotulo" for="imap-puerto">Puerto</label>
            <input id="imap-puerto" v-model="cuenta.imap_port" type="number" class="form-control" autocomplete="one-time-code" required />
          </div>
        </div>

        <BotonProbar class="probar-formulario" texto="Probar conexión" :probar="probar" />
        <p v-if="prueba" class="prueba" :class="prueba.bien ? 'bien' : 'mal'" role="status">
          {{ prueba.texto }}
        </p>
      </div>

      <footer>
        <button type="button" class="accion-secundaria" @click="router.back()">Cancelar</button>
        <button type="submit" class="accion-principal" :disabled="ocupado">
          <i class="bi bi-check-lg" aria-hidden="true"></i> Guardar
        </button>
      </footer>
    </form>

    <div id="modalBorrarCuenta" class="modal fade" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark">
          <div class="modal-header"><h5 class="modal-title">Borrar cuenta</h5></div>
          <div class="modal-body">¿Borrar la cuenta {{ porBorrar?.email }}?</div>
          <div class="modal-footer">
            <button type="button" class="accion-secundaria" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="accion-borrar" @click="borrar">
              <i class="bi bi-trash3" aria-hidden="true"></i> Borrar
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- container toasts -->
    <div class="toast-container position-fixed top-0 end-0 p-3">
      <div
        id="successToast"
        class="toast"
        role="alert"
        aria-live="assertive"
        aria-atomic="true"
      >
        <div class="toast-header">
          <i class="bi bi-check-circle-fill text-success me-2"></i>
          <strong class="me-auto">Éxito</strong>
          <small class="text-body-secondary">Ahora</small>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="toast"
            aria-label="Close"
          ></button>
        </div>
        <div class="toast-body" id="toastMessage">
          <!-- mensaje -->
        </div>
      </div>
    </div>

    <!-- toasts de errores -->
    <div
      class="toast-container position-fixed top-0 end-0 p-3"
      style="z-index: 1060"
    >
      <div
        id="errorToast"
        class="toast"
        role="alert"
        aria-live="assertive"
        aria-atomic="true"
      >
        <div class="toast-header">
          <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
          <strong class="me-auto">Error</strong>
          <small class="text-body-secondary">Ahora</small>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="toast"
            aria-label="Close"
          ></button>
        </div>
        <div class="toast-body" id="errorToastMessage">
          <!-- mensaje de error -->
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import BotonProbar from "@/components/BotonProbar.vue";
import EstadoCuenta from "@/components/EstadoCuenta.vue";
import { pedirCuentas, probarCuenta } from "@/cuentas";

const proveedores = {
  gmail: { nombre: "Gmail", smtp_host: "smtp.gmail.com", smtp_port: 587, encryption: "tls", imap_host: "imap.gmail.com", imap_port: 993 },
  zoho: { nombre: "Zoho", smtp_host: "smtp.zoho.com", smtp_port: 465, encryption: "ssl", imap_host: "imap.zoho.com", imap_port: 993 },
  otro: { nombre: "Otro", smtp_host: "", smtp_port: "", imap_host: "" },
};

const route = useRoute();
const router = useRouter();
const cuentas = ref([]);
const cuenta = ref(null);

// el servicio sale del servidor de envío; al elegir otro se llenan los datos
const proveedor = computed({
  get: () =>
    Object.keys(proveedores).find((p) => proveedores[p].smtp_host === cuenta.value?.smtp_host) ||
    "otro",
  set: (p) => {
    const { nombre, ...servidor } = proveedores[p];
    Object.assign(cuenta.value, servidor);
  },
});
const ocupado = ref(false);
const prueba = ref(null);
const titulo = computed(() => (cuenta.value?.id ? "Editar cuenta" : "Agregar cuenta"));

const cargar = () => pedirCuentas().then((r) => (cuentas.value = r));
onMounted(() => cargar().catch((e) => mostrarToastError(e.message)));

const abrir = (c = null) => {
  const { nombre, ...gmail } = proveedores.gmail;
  cuenta.value = { ...gmail, ...c, password: "" };
  prueba.value = null;
  if (!route.query.ver) router.push({ query: { ver: "cuenta" } });
};
watch(cuenta, () => (prueba.value = null), { deep: true });

const volver = () =>
  window.history.state?.back ? router.back() : router.push("/enviador-alterno");

const probarGuardada = (c) =>
  probarCuenta(c.id)
    .then((r) => cargar().then(() => !r.fallo))
    .catch((e) => {
      mostrarToastError(e.message);
      return false;
    });

const probar = () =>
  pedirCuentas({ accion: "probar", ...cuenta.value })
    .then((r) => {
      prueba.value = {
        bien: !r.fallo,
        texto: r.fallo || "Funciona: envió un correo de prueba a esta misma cuenta y puede leer.",
      };
      cargar();
      return !r.fallo;
    })
    .catch((e) => {
      prueba.value = { bien: false, texto: e.message };
      return false;
    });

const guardar = () => {
  ocupado.value = true;
  pedirCuentas({ accion: "guardar", ...cuenta.value })
    .then(cargar)
    .then(() => {
      router.back();
      mostrarToast("Cuenta guardada ✓");
    })
    .catch((e) => mostrarToastError(e.message))
    .finally(() => (ocupado.value = false));
};

const porBorrar = ref(null);
const modal = () => bootstrap.Modal.getOrCreateInstance(document.getElementById("modalBorrarCuenta"));
const pedirBorrar = (c) => {
  if (Number(c.campanas)) {
    mostrarToastError("Tiene campañas guardadas, no se puede borrar");
    return;
  }
  porBorrar.value = c;
  modal().show();
};
const borrar = () => {
  modal().hide();
  pedirCuentas({ accion: "borrar", id: porBorrar.value.id })
    .then(cargar)
    .then(() => mostrarToast("Cuenta borrada ✓"))
    .catch((e) => mostrarToastError(e.message));
};

/*  toasts */

function mostrarToast(mensaje) {
  // actualizar mensaje
  document.getElementById("toastMessage").textContent = mensaje;

  const toastElement = document.getElementById("successToast");
  const toast = new bootstrap.Toast(toastElement, {
    autohide: true,
    delay: 4000,
  });

  toast.show();
}

function mostrarToastError(mensaje) {
  // actualizar mensaje
  document.getElementById("errorToastMessage").textContent = mensaje;

  const toastElement = document.getElementById("errorToast");
  const toast = new bootstrap.Toast(toastElement, {
    autohide: true,
    delay: 5000,
  });

  toast.show();
}
</script>

<style scoped>
.archivos {
  display: flex;
  align-items: flex-start;
  gap: 20px;
}

.lista-archivos {
  flex: 1;
  min-width: 0;
}

.lanzamiento {
  display: flex;
  align-items: flex-end;
  gap: 20px;
  margin-bottom: 16px;
}

.lista-archivos ul {
  margin: 0;
  padding: 0;
  border: 1px solid var(--linea-echo);
  border-radius: 12px;
  background: white;
  list-style: none;
  overflow: hidden;
}

.lista-archivos li {
  display: flex;
  align-items: center;
  min-height: 76px;
  padding: 0 10px 0 20px;
  border-bottom: 1px solid var(--linea-echo);
}

.lista-archivos li:last-child {
  border-bottom: 0;
}

.lista-archivos li > i {
  color: var(--dark-echo);
  font-size: 1.75rem;
}

.datos {
  flex: 1;
  min-width: 0;
  padding: 0 14px;
}

.datos strong {
  display: block;
  font-size: 1.2rem;
}

.datos span {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 1.05rem;
}

.lista-archivos li > a,
.lista-archivos li > button {
  display: grid;
  place-items: center;
  width: 52px;
  height: 48px;
  border: 0;
  border-radius: 8px;
  background: none;
  color: var(--dark-echo);
  font-size: 1.4rem;
}

.lista-archivos li > .borrar {
  color: var(--cta-echo);
}

.lista-archivos li > a:hover,
.lista-archivos li > button:hover {
  background: var(--fondo-echo);
}

.sin-archivos {
  padding: 48px 24px;
  color: var(--medium-echo);
  font-size: 1.1rem;
  text-align: center;
}

.sin-archivos i {
  display: block;
  margin-bottom: 8px;
  font-size: 2.4rem;
}

.formulario {
  display: flex;
  flex: 0 0 440px;
  flex-direction: column;
  border: 1px solid var(--linea-echo);
  border-radius: 12px;
  background: white;
  color: var(--tinta-echo);
  overflow: hidden;
}

.campos {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 20px;
}

.campos h2 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
}

.rotulo {
  display: block;
  margin-bottom: 8px;
  color: var(--tinta-echo);
  font-weight: 600;
}

.lanzamiento h1 {
  flex: 1;
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
}

.datos span {
  overflow-wrap: anywhere;
}

.par {
  display: grid;
  grid-template-columns: 1fr 100px;
  gap: 8px;
}

.campos input,
.campos select {
  min-height: 48px;
}

.probar-formulario {
  align-self: flex-start;
}

.prueba {
  margin: 0;
  font-weight: 600;
}

.prueba.mal {
  color: var(--cta-echo);
}

.prueba.bien {
  color: var(--confirm-echo);
}

.nota {
  margin: 8px 0 0;
  color: var(--medium-echo);
}

.formulario footer {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 8px;
  padding: 12px 20px;
  border-top: 1px solid var(--linea-echo);
}

@media (min-width: 992px) {
  .archivos {
    padding: 0 12px;
  }

  /* al editar, el formulario ocupa el lugar de la lista: todos los datos a la vista */
  .archivos:has(.formulario) {
    justify-content: center;
  }

  .archivos:has(.formulario) .lista-archivos {
    display: none;
  }

  .formulario {
    flex: 0 1 900px;
  }

  .campos {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px 24px;
    padding: 18px 24px;
  }

  .campos h2,
  .campos .prueba {
    grid-column: 1 / -1;
  }

  .campos .rotulo {
    margin-bottom: 5px;
  }

  .campos input,
  .campos select {
    min-height: 42px;
  }

  .campos .nota {
    margin-top: 4px;
  }

  .probar-formulario {
    align-self: end;
    justify-self: start;
    margin-bottom: 4px;
  }

  .formulario footer {
    display: flex;
    justify-content: flex-end;
  }
}

/* celular y tablet: el formulario ocupa toda la pantalla */
@media (max-width: 991px) {
  .formulario {
    position: fixed;
    inset: 0;
    z-index: 1040;
    height: 100dvh;
    border: 0;
    border-radius: 0;
  }

  .campos {
    flex: 1;
    min-height: 0;
    padding: 16px;
    overflow-y: auto;
  }

  .campos h2 {
    display: none;
  }

  .formulario footer {
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
  }
}

@media (max-width: 767px) {
  .archivos {
    margin-inline: -8px;
  }

  .lanzamiento {
    display: block;
    margin: 0;
    padding: 12px 16px 14px;
  }

  /* a mano del pulgar, sobre el menú */
  .lanzamiento .accion-principal {
    position: fixed;
    right: 16px;
    bottom: calc(76px + env(safe-area-inset-bottom));
    z-index: 10;
    box-shadow: 0 4px 14px rgba(20, 33, 46, 0.3);
  }

  .lista-archivos ul {
    margin-bottom: 72px;
    border-inline: 0;
    border-radius: 0;
  }

  .lista-archivos li {
    padding: 0 6px 0 16px;
  }

  .lista-archivos li > a,
  .lista-archivos li > button {
    width: 44px;
  }
}
</style>
