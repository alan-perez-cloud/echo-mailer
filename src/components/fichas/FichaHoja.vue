<template>
  <!-- hoja A4 de 794 x 1123, reducida al ancho disponible -->
  <div ref="marco" class="marco" role="group" :aria-label="`Ficha de ${datos.nombre}`">
    <div ref="hoja" class="hoja" :class="idioma" :lang="codigoWeb(idioma)" :style="{ transform: `scale(${escala})` }">
      <header ref="portada">
        <img
          v-if="datos.foto"
          :src="urlFoto(datos.foto)"
          :style="{ objectPosition: `${focoDe(datos).x}% ${focoDe(datos).y}%` }"
          alt=""
        />
        <div class="sombra"></div>
        <div class="titular">
          <div ref="nombre" class="nombre">{{ datos.nombre }}</div>
          <p v-if="datos.estilo">{{ datos.estilo }}</p>
        </div>
      </header>

      <main ref="cuerpo" :class="{ una: unaColumna }">
        <div v-if="hayTextos" class="columna">
          <section v-if="datos.grupo">
            <h2>{{ t.grupo }}</h2>
            <p v-for="(p, i) in parrafos" :key="i">{{ p }}</p>
          </section>
          <section v-if="datos.festivales">
            <h2>{{ t.festivales }}</h2>
            <p class="lineas">{{ datos.festivales }}</p>
          </section>
          <section v-if="prensa.length">
            <h2>{{ t.prensa }}</h2>
            <blockquote v-for="(p, i) in prensa" :key="i">
              «{{ p.frase.replace(/^[«"“\s]+|[»"”\s]+$/g, "") }}»<span v-if="p.medio">{{ p.medio }}</span>
            </blockquote>
          </section>
        </div>
        <section v-if="musicos.length" class="columna musicos">
          <h2>{{ t.musicos }}</h2>
          <div v-for="(m, i) in musicos" :key="i">
            <h3 v-if="m.nombre">{{ m.nombre }}</h3>
            <p v-if="m.instrumento" class="instrumento">{{ m.instrumento }}</p>
            <p v-if="m.bio">{{ m.bio }}</p>
          </div>
        </section>
      </main>

      <footer v-if="hayContacto || susRedes.length">
        <div v-if="hayContacto" class="contacto">
          <span>{{ t.contacto }}</span>
          <b v-if="datos.contacto.nombre">{{ datos.contacto.nombre }}</b>
          <p v-if="datos.contacto.correo"><a :href="`mailto:${datos.contacto.correo}`">{{ datos.contacto.correo }}</a></p>
          <p v-if="datos.contacto.telefono">{{ datos.contacto.telefono }}</p>
        </div>
        <div v-if="susRedes.length" class="redes" :class="{ pocas: susRedes.length <= 2 }">
          <component
            :is="r.enlace ? 'a' : 'div'"
            v-for="r in susRedes"
            :key="r.red"
            :href="r.enlace || undefined"
            :target="r.enlace ? '_blank' : undefined"
            :rel="r.enlace ? 'noopener' : undefined"
          >
            <span>{{ r.red }}</span>
            <b
              >{{ r.nombre
              }}<svg v-if="r.enlace" class="flecha" viewBox="0 0 10 10" aria-hidden="true">
                <path d="M2 8 8 2M3.2 2H8v4.8" /></svg
            ></b>
          </component>
        </div>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { codigoWeb, focoDe, leerRed, redes, titulos, urlFoto } from "@/fichas";

const props = defineProps({
  datos: { type: Object, required: true },
  idioma: { type: String, required: true },
});
const emit = defineEmits(["ajuste"]);

const t = computed(() => titulos[props.idioma]);
const parrafos = computed(() => props.datos.grupo.split(/\n+/).filter((p) => p.trim()));
const musicos = computed(() => props.datos.musicos.filter((m) => m.nombre || m.instrumento || m.bio));
const prensa = computed(() => props.datos.prensa.filter((p) => p.frase));
const hayTextos = computed(() => props.datos.grupo || props.datos.festivales || prensa.value.length);
// si solo hay texto del grupo, va a todo lo ancho y los músicos debajo: así no queda media hoja vacía
const unaColumna = computed(
  () => !hayTextos.value || !musicos.value.length || (!props.datos.festivales && !prensa.value.length),
);
const hayContacto = computed(() => Object.values(props.datos.contacto).some(Boolean));
const susRedes = computed(() =>
  Object.entries(redes)
    .filter(([clave]) => props.datos.redes[clave])
    .map(([clave, r]) => ({
      red: clave === "web" ? t.value.web : r.nombre,
      ...leerRed(clave, props.datos.redes[clave], props.datos.nombre),
    })),
);

// letras de la ficha, con los alfabetos de los 7 idiomas
const LETRAS =
  "https://fonts.googleapis.com/css2?family=Golos+Text:wght@400..700&family=Noto+Sans+JP:wght@400..900&family=Noto+Sans+KR:wght@400..900&family=Unbounded:wght@500..800&display=swap";
if (!document.querySelector(`link[href="${LETRAS}"]`)) {
  document.head.append(Object.assign(document.createElement("link"), { rel: "stylesheet", href: LETRAS }));
}

const marco = ref(null);
const hoja = ref(null);
const portada = ref(null);
const nombre = ref(null);
const cuerpo = ref(null);
const escala = ref(1);

const PORTADA = 336;
const LETRA_MINIMA = 0.82; // 13.5 px en la hoja, unos 10 puntos impresos

const cabe = () => cuerpo.value.scrollHeight <= cuerpo.value.clientHeight;
const probarLetra = (desde, hasta) => {
  for (let k = desde; k >= hasta; k = Math.round((k - 0.02) * 100) / 100) {
    hoja.value.style.setProperty("--k", k);
    if (cabe()) return k;
  }
  return null;
};

const ajustarNombre = () => {
  const n = nombre.value;
  const entra = () => n.scrollWidth <= n.clientWidth;
  n.style.whiteSpace = "nowrap";
  for (let px = 58; px >= 40; px -= 2) {
    n.style.fontSize = `${px}px`;
    if (entra()) return;
  }
  n.style.whiteSpace = "normal";
  for (let px = 48; px >= 22; px -= 2) {
    n.style.fontSize = `${px}px`;
    if (entra() && n.offsetHeight <= px * 1.05 * 2 + 2) return;
  }
};

// Reparte la hoja: la letra crece o se achica, y si sobra lugar lo gana la foto
const ajustar = () => {
  if (!cuerpo.value) return;
  ajustarNombre();
  portada.value.style.height = `${PORTADA}px`;
  let letra = probarLetra(props.datos.foto ? 1.16 : 1.3, 0.94);
  if (!letra) {
    portada.value.style.height = "250px";
    letra = probarLetra(0.98, LETRA_MINIMA);
  } else {
    const fin = cuerpo.value.getBoundingClientRect().bottom;
    const ultimo = Math.max(...[...cuerpo.value.querySelectorAll("section, .musicos > *")].map((c) => c.getBoundingClientRect().bottom));
    const sobra = (fin - ultimo) / escala.value - 34;
    if (props.datos.foto && sobra > 0) {
      portada.value.style.height = `${PORTADA + Math.min(sobra, 300)}px`;
    }
  }
  emit("ajuste", { letra: letra || LETRA_MINIMA, cabe: !!letra, portada: portada.value.offsetHeight });
};

let observador;
onMounted(() => {
  observador = new ResizeObserver(([e]) => (escala.value = e.contentRect.width / 794));
  observador.observe(marco.value);
  escala.value = marco.value.clientWidth / 794 || 1;
  nextTick(ajustar);
  document.fonts.addEventListener("loadingdone", ajustar);
});
onBeforeUnmount(() => {
  observador.disconnect();
  document.fonts.removeEventListener("loadingdone", ajustar);
});
watch(() => [props.datos, props.idioma], () => nextTick(ajustar), { deep: true });
</script>

<style scoped>
.marco {
  width: 100%;
  aspect-ratio: 794 / 1123;
  overflow: hidden;
  border-radius: 4px;
  box-shadow: 0 14px 36px rgba(0, 0, 0, 0.45);
}

.hoja {
  --k: 1;
  --letra-hoja: "Golos Text", sans-serif;
  --letra-titulares: Unbounded, sans-serif;
  display: flex;
  flex-direction: column;
  width: 794px;
  height: 1123px;
  transform-origin: 0 0;
  overflow: hidden;
  background: #dfe6e8;
  color: #2d3b47;
  text-align: left;
  print-color-adjust: exact;
  -webkit-print-color-adjust: exact;
}

.hoja.jp {
  --letra-hoja: "Golos Text", "Noto Sans JP", sans-serif;
  --letra-titulares: Unbounded, "Noto Sans JP", sans-serif;
}

.hoja.ko {
  --letra-hoja: "Golos Text", "Noto Sans KR", sans-serif;
  --letra-titulares: Unbounded, "Noto Sans KR", sans-serif;
  word-break: keep-all;
}

/* los estilos generales de la aplicación no entran en la hoja */
#app .hoja,
#app .hoja * {
  font-family: var(--letra-hoja);
  letter-spacing: normal;
}

.hoja p,
.hoja h2,
.hoja h3,
.hoja blockquote {
  margin: 0;
}

/* se pueden pulsar, pero no se ven como enlaces */
#app .hoja a {
  color: inherit !important;
  text-decoration: none !important;
}

.hoja header {
  position: relative;
  flex: none;
  height: 336px;
  overflow: hidden;
  background: linear-gradient(105deg, #1d3444 0%, #2f5c6b 46%, #b8502a 100%);
}

.hoja header img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.sombra {
  position: absolute;
  inset: auto 0 0;
  height: 210px;
  background: linear-gradient(to top, #14202b 12%, rgba(20, 32, 43, 0));
}

.titular {
  position: absolute;
  inset: auto 44px 26px;
  color: white;
}

#app .hoja .nombre {
  overflow-wrap: break-word;
  font-family: var(--letra-titulares);
  font-weight: 800;
  line-height: 1.05;
  letter-spacing: -0.02em;
}

.titular p {
  margin-top: 10px;
  color: #ffd2bf;
  font-size: 18px;
  line-height: 24px;
}

.hoja main {
  display: grid;
  flex: 1;
  grid-template-columns: minmax(0, 1fr) 268px;
  align-items: start;
  column-gap: 38px;
  min-height: 0;
  padding: 28px 44px 22px;
  overflow: hidden;
}

.hoja main.una {
  grid-template-columns: minmax(0, 1fr);
  align-content: start;
  row-gap: calc(24px * var(--k));
}

.columna {
  display: flex;
  flex-direction: column;
  gap: calc(22px * var(--k));
}

.columna section {
  display: flex;
  flex-direction: column;
  gap: calc(9px * var(--k));
}

#app .hoja h2 {
  color: #14202b !important;
  font-family: var(--letra-titulares);
  font-size: calc(15px * var(--k));
  font-weight: 700;
  line-height: 1.35;
}

.columna p {
  font-size: calc(16.5px * var(--k));
  line-height: 1.5;
}

.columna .lineas {
  white-space: pre-line;
}

.hoja blockquote {
  color: #14202b;
  font-size: calc(17px * var(--k));
  font-weight: 500;
  line-height: 1.35;
}

.hoja blockquote span {
  display: block;
  color: #43525e;
  font-size: calc(14px * var(--k));
  font-weight: 400;
  line-height: 1.4;
}

.musicos {
  gap: calc(17px * var(--k));
}

.una .musicos {
  display: grid;
  align-items: start;
  grid-template-columns: 1fr 1fr;
  column-gap: 38px;
}

.una .musicos h2 {
  grid-column: 1 / -1;
}

#app .hoja h3 {
  color: #14202b;
  font-size: calc(17px * var(--k));
  font-weight: 700;
  line-height: 1.35;
}

.musicos p {
  font-size: calc(15.5px * var(--k));
  line-height: 1.36;
}

.musicos .instrumento {
  color: #a83a12;
  font-size: calc(15px * var(--k));
  font-weight: 600;
}

.hoja footer {
  display: flex;
  flex: none;
  align-items: center;
  gap: 32px;
  min-height: 128px;
  padding: 20px 44px;
  background: #14202b;
  color: white;
  overflow-wrap: anywhere;
}

.contacto {
  flex: 0 1 auto;
  max-width: 226px;
}

.contacto:only-child {
  flex: 1;
  max-width: none;
}

.contacto span,
.redes span {
  display: block;
  color: #ffb08f;
  font-size: 13px;
  line-height: 18px;
}

.contacto b {
  display: block;
  font-size: 17px;
  line-height: 23px;
}

.contacto p {
  font-size: 14px;
  line-height: 20px;
}

.redes {
  display: grid;
  flex: 1;
  /* cada columna mide lo que su nombre más largo; en la separación entra la flecha */
  grid-template-columns: repeat(3, auto);
  gap: 12px 26px;
}

.redes b {
  display: block;
  font-size: 14px;
  font-weight: 600;
  line-height: 19px;
}

/* señal discreta de que se puede pulsar */
.flecha {
  width: 0.62em;
  height: 0.62em;
  /* no ocupa ancho, para que nunca baje sola a otra línea */
  margin: 0 -0.97em 0 0.35em;
  vertical-align: 0.12em;
  fill: none;
  stroke: #ffb08f;
  stroke-width: 1.5;
}

.redes.pocas {
  grid-template-columns: none;
  grid-auto-flow: column;
  grid-auto-columns: auto;
}

.pocas span {
  font-size: 14px;
}

.pocas b {
  font-size: 17px;
  line-height: 24px;
}
</style>
