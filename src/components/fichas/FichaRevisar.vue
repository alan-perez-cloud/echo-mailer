<template>
  <div class="revisar">
    <div class="ver">
      <button type="button" :aria-pressed="viendo === 'original'" @click="viendo = 'original'">Original</button>
      <button type="button" :aria-pressed="viendo === 'copia'" @click="viendo = 'copia'">{{ enIdioma }}</button>
    </div>

    <div class="hojas" :class="viendo">
      <div class="de-original">
        <div class="cual"><Bandera :idioma="original.idioma" /> Original</div>
        <FichaHoja :datos="original.datos" :idioma="original.idioma" @ajuste="entraOriginal = $event.cabe" />
      </div>
      <div class="de-copia">
        <div class="cual"><Bandera :idioma="copia.idioma" /> {{ enIdioma }}</div>
        <FichaHoja :key="copia.idioma" :datos="traduccion" :idioma="copia.idioma" @ajuste="ajuste = $event" />
      </div>
    </div>

    <section class="panel textos">
      <div class="arriba">
        <h2>Textos en {{ enIdioma.toLowerCase() }}</h2>
        <p>Toca uno para corregirlo.</p>
      </div>
      <div class="lista">
        <div v-for="de in textos" :key="de" class="texto">
          <span class="de">{{ de }}</span>
          <textarea
            v-if="editando === de"
            ref="caja"
            v-model="borrador"
            class="form-control"
            :lang="codigoWeb(copia.idioma)"
            :aria-label="`Texto en ${enIdioma.toLowerCase()}`"
            @input="crecer"
            @blur="guardarTexto"
          ></textarea>
          <button v-else type="button" @click="editar(de)">{{ copia.datos[de] || de }}</button>
        </div>
      </div>
      <footer>
        <div v-if="!entra" class="nota-letra mal">
          <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
          <span>Hay demasiado texto para una página. Acorta alguno.</span>
        </div>
        <div v-else-if="ajuste.letra < 0.98" class="nota-letra">
          <i class="bi bi-info-circle" aria-hidden="true"></i>
          <span>La letra se achicó un poco para que entre.</span>
        </div>
        <p v-if="fallo" class="aviso" role="alert">{{ fallo }}</p>
        <button v-if="copia.aprobada_el" type="button" class="accion-principal" @click="emit('archivos')">
          <i class="bi bi-folder2-open" aria-hidden="true"></i> Ver en Archivos
        </button>
        <button v-else type="button" class="accion-principal" :disabled="!entra || aprobando" @mousedown.prevent @click="aprobar">
          <i class="bi bi-check-lg" aria-hidden="true"></i> {{ textoBoton }}
        </button>
      </footer>
    </section>
  </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from "vue";
import { aprobarFicha, codigoWeb, pedirFicha, textosDe, traducida } from "@/fichas";
import { nombreIdioma } from "@/idiomas";
import Bandera from "../Bandera.vue";
import FichaHoja from "./FichaHoja.vue";

const props = defineProps({
  campana: { type: String, required: true },
  original: { type: Object, required: true },
  copia: { type: Object, required: true },
});
const emit = defineEmits(["cambio", "aprobada", "archivos"]);

const enIdioma = computed(() => nombreIdioma(props.copia.idioma));
const textos = computed(() => textosDe(props.original.datos));
const traduccion = computed(() => traducida(props.original.datos, props.copia.datos));
const viendo = ref("copia");
const ajuste = ref({ letra: 1, cabe: true });
const entraOriginal = ref(true);
const entra = computed(() => ajuste.value.cabe && entraOriginal.value);
const fallo = ref("");
const aprobando = ref(false);

const textoBoton = computed(() =>
  aprobando.value ? "Creando el PDF..." : `Aprobar ${enIdioma.value.toLowerCase()}`,
);

const editando = ref("");
const borrador = ref("");
const caja = ref(null);
const crecer = () => {
  const c = caja.value?.[0];
  if (!c) return;
  c.style.height = "auto";
  c.style.height = `${c.scrollHeight + 2}px`;
};
const editar = async (de) => {
  editando.value = de;
  borrador.value = props.copia.datos[de] || de;
  await nextTick();
  crecer();
  caja.value?.[0]?.focus();
};
watch(() => props.copia.idioma, () => {
  editando.value = "";
  fallo.value = "";
  viendo.value = "copia";
});

// al aprobar se espera a que el texto quede guardado
let guardado = Promise.resolve();
const guardarTexto = () => {
  const de = editando.value;
  const a = borrador.value.trim();
  const idioma = props.copia.idioma;
  editando.value = "";
  if (!de || !a || a === props.copia.datos[de]) return;
  guardado = hacer(async () => {
    await pedirFicha(props.campana, "texto", { idioma, de, a });
    emit("cambio", idioma, de, a);
  });
};

const hacer = async (tarea) => {
  fallo.value = "";
  try {
    await tarea();
    return true;
  } catch (error) {
    fallo.value = error.message;
    return false;
  }
};

const aprobar = async () => {
  aprobando.value = true;
  const idioma = props.copia.idioma;
  guardarTexto();
  if ((await guardado) !== false) {
    await hacer(async () => {
      await aprobarFicha(props.campana, idioma);
      emit("aprobada", idioma);
    });
  }
  aprobando.value = false;
};
</script>

<style scoped>
.revisar {
  display: flex;
  align-items: flex-start;
  gap: 24px;
}

.ver {
  display: none;
}

.hojas {
  display: flex;
  flex: 1;
  justify-content: center;
  gap: 26px;
  min-width: 0;
}

.hojas > div {
  flex: 1;
  max-width: 460px;
  min-width: 0;
}

.cual {
  display: flex;
  align-items: center;
  gap: 9px;
  margin-bottom: 10px;
  font-family: var(--letra-titulo), sans-serif;
  font-size: 1.06rem;
  font-weight: 600;
}

.textos {
  display: flex;
  flex: 0 0 380px;
  flex-direction: column;
  box-shadow: none !important;
}

.arriba {
  padding: 20px 22px 8px;
}

.arriba h2 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 600;
}

.arriba p {
  margin: 2px 0 0;
  color: var(--texto-suave);
}

.lista {
  padding: 0 22px;
}

.texto {
  padding: 11px 0;
  border-bottom: 1px solid var(--linea);
}

.texto:last-child {
  border-bottom: 0;
}

.de {
  display: block;
  color: var(--texto-suave);
  font-size: 0.9rem;
  white-space: pre-line;
}

.texto button {
  display: block;
  width: 100%;
  padding: 3px 0;
  border: 0;
  border-radius: 8px;
  background: none;
  color: var(--texto);
  text-align: left;
  white-space: pre-line;
}

.texto button:hover {
  background: var(--realce);
}

.texto textarea {
  margin-top: 7px;
  padding: 10px 14px;
  line-height: 23px;
  resize: none;
  overflow: hidden;
}

#app .textos footer {
  flex-direction: column;
  align-items: stretch;
}

.nota-letra {
  display: flex;
  gap: 10px;
  padding: 11px 14px;
  border-radius: 14px;
  background: rgba(227, 178, 60, 0.14);
}

.nota-letra i {
  color: var(--oro-claro);
}

.nota-letra.mal {
  background: rgba(214, 64, 58, 0.24);
}

.nota-letra.mal i {
  color: var(--rojo-claro);
}

@media (min-width: 1200px) {
  .textos {
    position: sticky;
    top: 78px;
    max-height: calc(100dvh - 100px);
  }

  .lista {
    overflow-y: auto;
  }
}

@media (max-width: 1199px) {
  .revisar {
    flex-direction: column;
    align-items: stretch;
  }

  .textos {
    flex: none;
  }
}

@media (max-width: 767px) {
  .revisar {
    gap: 16px;
  }

  .ver {
    display: flex;
    gap: 8px;
  }

  .ver button {
    flex: 1;
    min-height: 44px;
    border: 1px solid var(--borde);
    border-radius: 999px;
    background: transparent;
    color: var(--texto);
    font-weight: 600;
  }

  .ver button[aria-pressed="true"] {
    border-color: var(--activo);
    background: var(--activo);
    color: var(--sobre-activo);
  }

  .cual,
  .hojas.copia .de-original,
  .hojas.original .de-copia {
    display: none;
  }

  .arriba {
    padding: 18px 16px 6px;
  }

  .lista {
    padding: 0 16px;
  }
}
</style>
