<template>
  <form class="panel" @submit.prevent="$emit('seguir')">
    <div class="zona rejilla">
      <div class="grupo-campos">
        <div>
          <span class="rotulo">Foto</span>
          <div class="foto">
            <div class="muestra" :style="d.foto && { backgroundImage: `url(${urlFoto(d.foto)})` }">
              <template v-if="!d.foto">Foto del grupo</template>
            </div>
            <label class="accion-secundaria" :class="{ ocupado: subiendo }">
              <i class="bi bi-image" aria-hidden="true"></i>
              {{ subiendo ? "Subiendo..." : d.foto ? "Cambiar" : "Agregar" }}
              <input type="file" accept="image/*" :disabled="subiendo" @change="elegirFoto" />
            </label>
            <button v-if="d.foto" type="button" class="quitar" aria-label="Quitar foto" @click="d.foto = ''">
              <i class="bi bi-trash3" aria-hidden="true"></i>
            </button>
          </div>
          <p v-if="falloFoto" class="aviso">{{ falloFoto }}</p>
        </div>
        <div>
          <label class="rotulo" for="f-nombre">Nombre del grupo</label>
          <input autocomplete="one-time-code" id="f-nombre" v-model="d.nombre" class="form-control" maxlength="200" required />
        </div>
        <div>
          <label class="rotulo" for="f-estilo">Estilo y ciudad</label>
          <CampoFicha id="f-estilo" v-model="d.estilo" v-bind="comun" />
        </div>
        <div>
          <label class="rotulo" for="f-grupo">El grupo</label>
          <CampoFicha id="f-grupo" v-model="d.grupo" :filas="8" v-bind="comun" />
        </div>
        <div>
          <label class="rotulo" for="f-festivales">Festivales y escenarios</label>
          <CampoFicha id="f-festivales" v-model="d.festivales" :filas="3" v-bind="comun" />
        </div>
      </div>

      <div class="grupo-campos">
        <div>
          <span class="rotulo">Los músicos</span>
          <div v-for="(m, i) in d.musicos" :key="i" class="fila musico">
            <div class="datos-fila">
              <input autocomplete="one-time-code" v-model="m.nombre" class="form-control nombre" placeholder="Nombre" aria-label="Nombre" maxlength="120" />
              <input autocomplete="one-time-code" v-model="m.instrumento" class="form-control" placeholder="Instrumento" aria-label="Instrumento" maxlength="120" />
              <CampoFicha v-model="m.bio" class="ancho" etiqueta="Biografía corta" placeholder="Biografía corta" v-bind="comun" />
            </div>
            <button type="button" class="quitar" :aria-label="`Quitar ${m.nombre || 'músico'}`" @click="d.musicos.splice(i, 1)">
              <i class="bi bi-trash3" aria-hidden="true"></i>
            </button>
          </div>
          <button type="button" class="accion-secundaria" @click="d.musicos.push({ nombre: '', instrumento: '', bio: '' })">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar músico
          </button>
        </div>
      </div>

      <div>
        <span class="rotulo">Prensa</span>
        <div v-for="(p, i) in d.prensa" :key="i" class="fila">
          <div class="datos-fila">
            <CampoFicha v-model="p.frase" class="ancho" etiqueta="Frase" placeholder="Frase" v-bind="comun" />
            <input autocomplete="one-time-code" v-model="p.medio" class="form-control ancho" placeholder="Medio" aria-label="Medio" maxlength="200" />
          </div>
          <button type="button" class="quitar" aria-label="Quitar frase" @click="d.prensa.splice(i, 1)">
            <i class="bi bi-trash3" aria-hidden="true"></i>
          </button>
        </div>
        <button type="button" class="accion-secundaria" @click="d.prensa.push({ frase: '', medio: '' })">
          <i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar frase
        </button>
      </div>

      <div class="grupo-campos">
        <div>
          <span class="rotulo">Contacto</span>
          <div class="datos-fila">
            <input autocomplete="one-time-code" v-model="d.contacto.nombre" class="form-control ancho" placeholder="Nombre" aria-label="Nombre del contacto" maxlength="120" />
            <input autocomplete="one-time-code" v-model="d.contacto.correo" type="email" class="form-control" placeholder="Correo" aria-label="Correo" maxlength="150" />
            <input autocomplete="one-time-code" v-model="d.contacto.telefono" type="tel" class="form-control" placeholder="Teléfono" aria-label="Teléfono" maxlength="60" />
          </div>
        </div>
        <div>
          <span class="rotulo">Redes</span>
          <div class="datos-fila redes">
            <label v-for="(r, clave) in redes" :key="clave">
              <i class="bi" :class="r.icono" aria-hidden="true"></i>
              <input autocomplete="one-time-code" v-model="d.redes[clave]" class="form-control" :placeholder="clave === 'web' ? 'Enlace de la web' : `Enlace de ${r.nombre}`" :aria-label="r.nombre" maxlength="300" />
            </label>
          </div>
        </div>
      </div>
    </div>

    <footer>
      <p v-if="fallo" class="aviso" role="alert">{{ fallo }}</p>
      <button type="button" class="accion-secundaria" @click="$emit('cancelar')">Cancelar</button>
      <button type="submit" class="accion-principal" :disabled="guardando || subiendo">
        <i class="bi bi-arrow-right" aria-hidden="true"></i> Elegir idiomas
      </button>
    </footer>
  </form>
</template>

<script setup>
import { computed, ref } from "vue";
import { redes, subirFoto, urlFoto } from "@/fichas";
import CampoFicha from "./CampoFicha.vue";

const props = defineProps({
  campana: { type: String, required: true },
  idioma: { type: String, required: true },
  guardando: Boolean,
  fallo: { type: String, default: "" },
});
defineEmits(["seguir", "cancelar"]);
const d = defineModel({ type: Object, required: true });

// la corrección nunca toca estos nombres
const comun = computed(() => ({
  campana: props.campana,
  idioma: props.idioma,
  nombres: [d.value.nombre, d.value.contacto.nombre, ...d.value.musicos.map((m) => m.nombre)].filter(Boolean),
}));

const subiendo = ref(false);
const falloFoto = ref("");
const elegirFoto = async (e) => {
  const archivo = e.target.files[0];
  e.target.value = "";
  if (!archivo) return;
  subiendo.value = true;
  falloFoto.value = "";
  try {
    d.value.foto = await subirFoto(props.campana, archivo);
  } catch (error) {
    falloFoto.value = error.message;
  } finally {
    subiendo.value = false;
  }
};
</script>

<style scoped>
.rejilla {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  align-items: start;
  gap: 24px 40px;
  padding: 24px 28px;
}

.grupo-campos {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.rotulo {
  display: block;
  margin-bottom: 7px;
}

.foto {
  display: flex;
  align-items: center;
  gap: 12px;
}

.muestra {
  display: grid;
  place-items: center;
  width: 200px;
  aspect-ratio: 16 / 9;
  border-radius: 14px;
  background: linear-gradient(105deg, #1d3444 0%, #2f5c6b 46%, #b8502a 100%) center / cover;
}

.foto label {
  position: relative;
  display: inline-flex;
  border: 1px solid;
  cursor: pointer;
}

.foto label.ocupado {
  opacity: 0.6;
}

.foto input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
}

.foto label:focus-within {
  outline: 2px solid var(--oro);
}

.fila {
  display: flex;
  gap: 4px;
  margin-bottom: 12px;
}

.fila.musico {
  padding-bottom: 12px;
  border-bottom: 1px solid var(--linea);
}

.datos-fila {
  display: grid;
  flex: 1;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 8px;
  min-width: 0;
}

.ancho {
  grid-column: 1 / -1;
}

.nombre {
  font-weight: 600;
}

.redes {
  gap: 10px;
}

.redes label {
  display: flex;
  align-items: center;
  gap: 10px;
}

.redes i {
  color: var(--oro-claro);
  font-size: 1.25rem;
}

.quitar {
  flex: none;
  width: 40px;
  height: 44px;
  border: 0;
  border-radius: 12px;
  background: none;
  color: var(--rojo-claro);
  font-size: 1.15rem;
}

.quitar:hover {
  background: var(--realce);
}

.aviso {
  margin: 6px 0 0;
}

@media (max-width: 991px) {
  .rejilla {
    grid-template-columns: minmax(0, 1fr);
    padding: 18px 16px;
  }
}

@media (max-width: 575px) {
  .muestra {
    width: 160px;
  }

  .datos-fila {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
