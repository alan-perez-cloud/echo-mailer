<template>
  <div class="campo-ficha">
    <textarea
      :id="id"
      ref="caja"
      :value="modelValue"
      class="form-control"
      :rows="filas"
      :aria-label="etiqueta"
      :placeholder="placeholder"
      :lang="codigoWeb(idioma)"
      spellcheck="true"
      @input="escribir($event.target.value)"
      @change="corregir"
      @keydown.enter="filas === 1 && $event.preventDefault()"
    ></textarea>
    <div v-if="correccion" class="correccion" role="status">
      <i class="bi bi-spellcheck" aria-hidden="true"></i>
      <span>
        Corregido:
        <template v-for="(c, i) in correccion.cambios" :key="i"
          ><template v-if="i">, </template><s>{{ c.mal }}</s> <b>{{ c.bien }}</b></template
        >
      </span>
      <button type="button" class="accion-secundaria" @click="correccion = null">Aceptar</button>
      <button type="button" class="accion-secundaria" @click="deshacer">Deshacer</button>
    </div>
  </div>
</template>

<script setup>
import { nextTick, onMounted, ref, watch } from "vue";
import { codigoWeb, pedirFicha } from "@/fichas";

const props = defineProps({
  modelValue: { type: String, default: "" },
  id: { type: String, default: undefined },
  etiqueta: { type: String, default: undefined },
  placeholder: { type: String, default: undefined },
  filas: { type: Number, default: 1 },
  idioma: { type: String, required: true },
  campana: { type: String, required: true },
  nombres: { type: Array, default: () => [] },
});
const emit = defineEmits(["update:modelValue"]);

const caja = ref(null);
const correccion = ref(null);

const crecer = () => {
  if (!caja.value) return;
  caja.value.style.height = "auto";
  caja.value.style.height = `${caja.value.scrollHeight + 2}px`;
};
onMounted(crecer);
watch(() => props.modelValue, () => nextTick(crecer));

const escribir = (texto) => {
  correccion.value = null;
  emit("update:modelValue", texto);
};

// una sola vez, al salir del campo. Si falla no estorba: queda en el registro
let deshecho = "";
const corregir = async () => {
  const texto = props.modelValue;
  if (texto.trim().length < 4 || texto === deshecho) return;
  try {
    const r = await pedirFicha(props.campana, "corregir", { idioma: props.idioma, texto, nombres: props.nombres });
    if (r.cambios?.length && props.modelValue === texto) {
      emit("update:modelValue", r.texto);
      correccion.value = { antes: texto, cambios: r.cambios };
    }
  } catch {
    // el corrector del navegador sigue marcando las faltas
  }
};

const deshacer = () => {
  deshecho = correccion.value.antes;
  emit("update:modelValue", deshecho);
  correccion.value = null;
};
</script>

<style scoped>
.campo-ficha {
  flex: 1;
  min-width: 0;
}

textarea {
  min-height: 44px;
  padding: 9px 14px;
  line-height: 24px;
  resize: none;
  overflow: hidden;
}

.correccion {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 10px;
  margin-top: 7px;
  padding: 9px 12px;
  border-radius: 14px;
  background: rgba(227, 178, 60, 0.14);
}

.correccion i {
  color: var(--oro-claro);
}

.correccion span {
  flex: 1 1 240px;
}

.correccion s {
  color: var(--texto-suave);
}

.correccion b {
  font-weight: 600;
}

#app .correccion button {
  min-height: 36px !important;
}
</style>
