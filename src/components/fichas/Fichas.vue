<template>
  <div class="ficha">
    <header class="barra-volver">
      <button type="button" aria-label="Volver" @click="volver">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
      </button>
      <i class="bi" :class="icono" aria-hidden="true"></i> {{ titulo }}
    </header>

    <div class="contenido">
      <div class="encabezado">
        <button type="button" class="chico" @click="volver">
          <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver
        </button>
        <h1>{{ titulo }}</h1>

        <label v-if="paso === 'datos' && borrador" class="escribes">
          Escribes en <Bandera :idioma="idioma" />
          <select v-model="idioma" class="form-select" aria-label="Idioma en que escribes">
            <option v-for="i in listaIdiomas" :key="i.codigo" :value="i.codigo">{{ i.nombre }}</option>
          </select>
        </label>

        <div v-if="paso === 'revisar'" class="banderas">
          <button
            v-for="c in copias"
            :key="c.idioma"
            type="button"
            :aria-label="nombreIdioma(c.idioma) + (c.aprobada_el ? ', aprobado' : '')"
            :aria-pressed="c.idioma === copia?.idioma"
            @click="viendo = c.idioma"
          >
            <Bandera :idioma="c.idioma" />
            <i v-if="c.aprobada_el" class="bi bi-check-circle-fill" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <p v-if="falloCarga" class="aviso" role="alert">{{ falloCarga }}</p>

      <template v-else-if="cargado">
        <div v-if="paso === 'nueva'" class="caminos">
          <h2>¿Cómo la quieres hacer?</h2>
          <button type="button" @click="ir('datos')">
            <i class="bi bi-card-checklist" aria-hidden="true"></i>
            <strong>Crear desde cero</strong>
            <span>Llenas un formulario con textos y foto, y se arma en los idiomas que elijas.</span>
          </button>
          <button type="button" disabled>
            <i class="bi bi-translate" aria-hidden="true"></i>
            <strong>Traducir una ya diseñada</strong>
            <span>Subes la ficha del grupo y se copia en otros idiomas, respetando su diseño.</span>
            <span class="tipos-archivo">
              <em><i class="bi bi-filetype-docx" aria-hidden="true"></i> Word</em>
              <em><i class="bi bi-filetype-pptx" aria-hidden="true"></i> PowerPoint</em>
            </span>
          </button>
        </div>

        <FichaDatos
          v-else-if="paso === 'datos'"
          v-model="borrador"
          :campana="campana"
          :idioma="idioma"
          :guardando="guardando"
          :fallo="fallo"
          @seguir="guardar"
          @cancelar="cancelar"
        />
        <FichaIdiomas
          v-else-if="paso === 'idiomas'"
          :campana="campana"
          :original="original"
          :copias="copias"
          @listo="cargar().then(() => ir('revisar'))"
        />
        <FichaRevisar
          v-else-if="paso === 'revisar'"
          :campana="campana"
          :original="original"
          :copia="copia"
          @cambio="cambiarTexto"
          @aprobada="marcarAprobada"
          @archivos="alArchivos"
        />
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { API } from "@/api";
import { fichaVacia, pedirFicha } from "@/fichas";
import { listaIdiomas, nombreIdioma } from "@/idiomas";
import Bandera from "../Bandera.vue";
import FichaDatos from "./FichaDatos.vue";
import FichaIdiomas from "./FichaIdiomas.vue";
import FichaRevisar from "./FichaRevisar.vue";

const pasos = {
  nueva: { titulo: "Nueva ficha", icono: "bi-file-earmark-plus" },
  datos: { titulo: "Datos de la ficha", icono: "bi-card-checklist" },
  idiomas: { titulo: "Idiomas de la ficha", icono: "bi-translate" },
  revisar: { titulo: "Revisar fichas", icono: "bi-translate" },
};

const route = useRoute();
const router = useRouter();
const campana = route.params.campana;

const fichas = ref([]);
const cargado = ref(false);
const falloCarga = ref("");
const original = computed(() => fichas.value.find((f) => f.original));
const copias = computed(() =>
  listaIdiomas.map((i) => fichas.value.find((f) => !f.original && f.idioma === i.codigo)).filter(Boolean),
);

const paso = computed(() => (pasos[route.params.paso] ? route.params.paso : "nueva"));
const titulo = computed(() => pasos[paso.value].titulo);
const icono = computed(() => pasos[paso.value].icono);

const ir = (p) => router.push(`/ficha/${campana}/${p}`);
const alArchivos = () => router.push({ path: "/archivos", query: { lanzamiento: campana } });
const volver = () => (window.history.state?.back ? router.back() : alArchivos());

// no se puede entrar a un paso que todavía no tiene con qué trabajar
watch([paso, cargado], () => {
  if (!cargado.value) return;
  if (paso.value === "idiomas" && !original.value) router.replace(`/ficha/${campana}/datos`);
  if (paso.value === "revisar" && !copias.value.length) router.replace(`/ficha/${campana}/${original.value ? "idiomas" : "datos"}`);
}, { flush: "sync" });

/* datos: lo que se va escribiendo queda en este navegador hasta guardarlo */
const clave = `ficha-${campana}`;
const borrador = ref(null);
const idioma = ref("esp");
const guardando = ref(false);
const fallo = ref("");

const borradorGuardado = () => {
  try {
    return JSON.parse(localStorage.getItem(clave));
  } catch {
    return null;
  }
};
const olvidarBorrador = () => {
  try {
    localStorage.removeItem(clave);
  } catch {
    // el navegador no deja guardar: no hay nada que borrar
  }
};

const llenar = async () => {
  const mio = borradorGuardado();
  idioma.value = mio?.idioma || original.value?.idioma || "esp";
  const datos = mio?.datos || original.value?.datos;
  if (datos) {
    borrador.value = { ...fichaVacia(), ...JSON.parse(JSON.stringify(datos)) };
    return;
  }
  const lista = await fetch(`${API}/config/conex-campanas.php`).then((r) => r.json());
  borrador.value = { ...fichaVacia(), nombre: lista.find((c) => c.id == campana)?.artista || "" };
};

let vigilar = false;
watch([borrador, idioma], () => {
  if (!vigilar) return;
  try {
    localStorage.setItem(clave, JSON.stringify({ idioma: idioma.value, datos: borrador.value }));
  } catch {
    // sin espacio en el navegador: se guarda igual al seguir
  }
}, { deep: true, flush: "sync" });

const cargar = async () => {
  fichas.value = await pedirFicha(campana);
};

onMounted(async () => {
  try {
    await cargar();
    await llenar();
    cargado.value = true;
    vigilar = true;
  } catch {
    falloCarga.value = "No se pudo cargar la ficha";
  }
});

const guardar = async () => {
  guardando.value = true;
  fallo.value = "";
  try {
    await pedirFicha(campana, "guardar", { idioma: idioma.value, datos: borrador.value });
    await cargar();
    olvidarBorrador();
    ir("idiomas");
  } catch (error) {
    fallo.value = error.message;
  } finally {
    guardando.value = false;
  }
};

const cancelar = () => {
  vigilar = false;
  olvidarBorrador();
  alArchivos();
};

/* revisar */
const viendo = ref("");
const copia = computed(
  () =>
    copias.value.find((c) => c.idioma === viendo.value) ||
    copias.value.find((c) => !c.aprobada_el) ||
    copias.value[0],
);

const cambiarTexto = (codigo, de, a) => {
  const c = copias.value.find((c) => c.idioma === codigo);
  c.datos[de] = a;
  c.aprobada_el = null;
};

// al aprobar una pasa a la siguiente que falta; con la última, a ver todas en Archivos
const marcarAprobada = (codigo) => {
  copias.value.find((c) => c.idioma === codigo).aprobada_el = new Date().toISOString();
  const falta = copias.value.find((c) => !c.aprobada_el);
  if (falta) viendo.value = falta.idioma;
  else alArchivos();
};
</script>

<style scoped>
.contenido {
  padding: 0 12px 28px;
}

.encabezado {
  display: flex;
  align-items: center;
  gap: 18px;
  margin-bottom: 22px;
}

.encabezado h1 {
  flex: 1;
  margin: 0;
}

.encabezado .chico {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 40px;
  padding: 0 18px;
  border: 1px solid var(--borde);
  border-radius: 999px;
  background: transparent;
  color: var(--texto);
}

.encabezado .chico i {
  color: var(--oro-claro);
}

.escribes {
  display: flex;
  align-items: center;
  gap: 9px;
  white-space: nowrap;
}

.escribes select {
  width: 150px;
}

.banderas {
  display: flex;
  gap: 8px;
}

.banderas button {
  position: relative;
  display: grid;
  place-items: center;
  width: 50px;
  height: 44px;
  padding: 0;
  border: 1px solid var(--borde);
  border-radius: 14px;
  background: transparent;
}

.banderas button[aria-pressed="true"] {
  border-color: var(--activo);
  background: var(--activo);
}

.banderas i {
  position: absolute;
  top: -8px;
  right: -5px;
  border-radius: 50%;
  background: #0f1d28;
  color: var(--verde-claro);
  font-size: 1.1rem;
  line-height: 1;
}

.caminos {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 20px;
  max-width: 920px;
  margin: 34px auto 0;
}

.caminos h2 {
  grid-column: 1 / -1;
  margin: 0;
  font-size: 1.3rem;
  font-weight: 600;
}

.caminos button {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 12px;
  padding: 28px;
  border: 1px solid var(--linea);
  border-radius: 18px;
  background: var(--panel);
  box-shadow: var(--sombra);
  color: var(--texto);
  font-size: 1.06rem;
  text-align: left;
}

.caminos button:not(:disabled):hover {
  background: var(--realce);
}

.caminos button:disabled {
  opacity: 0.5;
}

.caminos button > i {
  color: var(--oro-claro);
  font-size: 2.4rem;
  line-height: 1;
}

.caminos strong {
  font-size: 1.44rem;
}

.tipos-archivo {
  display: flex;
  gap: 8px;
}

.tipos-archivo em {
  padding: 4px 12px;
  border: 1px solid var(--borde);
  border-radius: 999px;
  font-size: 0.95rem;
  font-style: normal;
}

/* panel que comparten los pasos */
.ficha :deep(.panel) {
  border: 1px solid var(--linea);
  border-radius: 18px;
  background: var(--panel);
  box-shadow: var(--sombra);
}

.ficha :deep(.panel.angosto) {
  max-width: 760px;
  margin: 24px auto 0;
}

.ficha :deep(.panel footer) {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  padding: 16px 28px;
  border-top: 1px solid var(--linea);
}

.ficha :deep(footer .aviso) {
  flex: 1;
  margin: 0;
}

.ficha :deep(.accion-principal),
.ficha :deep(.accion-secundaria) {
  display: inline-flex;
}

.ficha :deep(.accion-principal:disabled) {
  opacity: 0.55;
}

.ficha :deep(.accion-secundaria i) {
  color: var(--oro-claro);
}

/* en celular ocupa la pantalla, con los botones siempre abajo */
@media (max-width: 991px) {
  .ficha {
    position: fixed;
    inset: 0;
    z-index: 1040;
    display: flex;
    flex-direction: column;
    background: linear-gradient(160deg, #1a3040, #101d28);
  }

  .contenido {
    flex: 1;
    min-height: 0;
    padding: 18px 16px 24px;
    overflow-y: auto;
  }

  .encabezado {
    margin-bottom: 12px;
  }

  #app .encabezado h1,
  #app .encabezado .chico {
    display: none;
  }

  .caminos {
    margin-top: 4px;
  }

  .ficha :deep(.panel footer) {
    position: sticky;
    bottom: -24px;
    padding: 14px 16px;
    border-radius: 0 0 18px 18px;
    background: #16293a;
  }

  .ficha :deep(.panel footer .aviso) {
    flex: 1 0 100%;
  }

  .ficha :deep(.panel footer) {
    flex-wrap: wrap;
  }

  .ficha :deep(footer .accion-principal) {
    flex: 1;
  }
}

@media (max-width: 575px) {
  .banderas {
    gap: 7px;
  }

  .banderas button {
    width: 52px;
  }

  .caminos {
    grid-template-columns: minmax(0, 1fr);
  }

  .caminos button {
    padding: 22px;
  }
}
</style>
