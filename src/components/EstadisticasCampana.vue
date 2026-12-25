<template>
  <div class="modal fade" id="modalEstadisticas" tabindex="-1" aria-hidden="true">
    <div
      class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl"
    >
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            {{ datos ? `${datos.nombre_lanzamiento}, ${datos.artista}` : "" }}
          </h5>
          <button
            type="button"
            class="btn-close btn-close-white"
            data-bs-dismiss="modal"
            aria-label="Cerrar"
          ></button>
        </div>

        <div class="modal-body">
          <p v-if="!datos">Cargando resultados...</p>

          <div v-else class="resultados">
            <section class="resumen">
              <div class="porcentaje">{{ datos.porcentaje }} %</div>
              <div>
                {{ datos.respondieron }} de {{ datos.contactados }} medios
                respondieron
              </div>
              <div class="barra">
                <div :style="{ width: datos.porcentaje + '%' }"></div>
              </div>
            </section>

            <section>
              <h6>Respuestas por día</h6>
              <p v-if="!datos.dias.length">Todavía no hay respuestas.</p>
              <div v-else class="dias">
                <div v-for="d in datos.dias" :key="d.dia" class="dia">
                  <b>{{ d.cantidad }}</b>
                  <div :style="{ height: alto(d.cantidad) }"></div>
                  {{ diaCorto(d.dia) }}
                </div>
              </div>
            </section>

            <section>
              <h6>Respondieron por país</h6>
              <div v-for="p in datos.paises" :key="p.pais" class="pais">
                <span>{{ p.pais }}</span>
                <div class="barra">
                  <div
                    :style="{ width: (p.respondieron / p.contactados) * 100 + '%' }"
                  ></div>
                </div>
                <span>{{ p.respondieron }} de {{ p.contactados }}</span>
              </div>
            </section>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-edark" data-bs-dismiss="modal">
            Cerrar
          </button>
          <button
            type="button"
            class="btn-econf"
            :disabled="!datos"
            @click="exportarPDF"
          >
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Exportar PDF
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- informe para el cliente, solo se ve al imprimir -->
  <Teleport to="body">
    <article v-if="datos" class="informe">
      <header>
        <div>
          <h1>{{ datos.nombre_lanzamiento }}</h1>
          <p>
            {{ datos.artista }}, {{ datos.tipo_de_lanzamiento }},
            {{ datos.genero }}
          </p>
        </div>
        <p>Resultados de campaña<br />{{ periodo }}</p>
      </header>

      <section class="cifras">
        <div><b>{{ datos.contactados }}</b>medios contactados</div>
        <div><b>{{ datos.respondieron }}</b>respondieron</div>
        <div><b>{{ datos.paises.length }}</b>países</div>
      </section>

      <section>
        <h2>Por país</h2>
        <table>
          <thead>
            <tr>
              <th>País</th>
              <th>Contactados</th>
              <th>Respondieron</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in datos.paises" :key="p.pais">
              <td>{{ p.pais }}</td>
              <td>{{ p.contactados }}</td>
              <td>{{ p.respondieron }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section v-if="datos.dias.length">
        <h2>Respuestas por día</h2>
        <div class="dias">
          <div v-for="d in datos.dias" :key="d.dia" class="dia">
            <b>{{ d.cantidad }}</b>
            <div :style="{ height: alto(d.cantidad) }"></div>
            {{ diaCorto(d.dia) }}
          </div>
        </div>
      </section>
    </article>
  </Teleport>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({ datos: { type: Object, default: null } });

const aFecha = (dia) => new Date(`${dia.slice(0, 10)}T00:00`);
const fechaLarga = (dia) =>
  aFecha(dia).toLocaleDateString("es", {
    day: "numeric",
    month: "long",
    year: "numeric",
  });
const diaCorto = (dia) =>
  aFecha(dia).toLocaleDateString("es", { day: "numeric", month: "short" });

const maximo = computed(() =>
  Math.max(...props.datos.dias.map((d) => d.cantidad)),
);
const alto = (cantidad) => `${Math.round((cantidad / maximo.value) * 150)}px`;

const periodo = computed(() => {
  const inicio = fechaLarga(props.datos.fecha_creacion);
  const ultimo = props.datos.dias.at(-1);
  return ultimo ? `${inicio} al ${fechaLarga(ultimo.dia)}` : inicio;
});

// El navegador guarda el PDF: así salen bien todos los alfabetos.
// El título de la página es el nombre que propone para el archivo.
function exportarPDF() {
  const titulo = document.title;
  document.title = `Resultados ${props.datos.nombre_lanzamiento}`;
  window.addEventListener("afterprint", () => (document.title = titulo), {
    once: true,
  });
  window.print();
}
</script>

<style scoped>
.modal-header,
.modal-footer {
  background: var(--dark-echo);
  color: var(--light-echo);
  border-color: var(--medium-echo);
}

.modal-title {
  color: var(--light-echo);
  font-weight: 600;
}

.modal-body {
  background: var(--light-echo);
  color: var(--dark-echo);
}

.resultados {
  display: grid;
  grid-template-columns: 220px minmax(0, 1fr) minmax(0, 1fr);
  gap: 2rem;
}

.porcentaje {
  font-size: 3.6rem;
  line-height: 1.1;
  font-weight: 700;
}

h6 {
  font-weight: 700;
}

.barra {
  height: 12px;
  margin-block: 0.4rem;
  border-radius: 6px;
  background: rgba(55, 77, 95, 0.2);
}

.barra div {
  height: 12px;
  border-radius: 6px;
  background: var(--dark-echo);
}

.pais {
  display: grid;
  grid-template-columns: 110px minmax(0, 1fr) 70px;
  gap: 0.75rem;
  align-items: center;
}

.pais span:last-child {
  text-align: right;
}

.dias {
  display: flex;
  align-items: flex-end;
  gap: 0.5rem;
  overflow-x: auto;
}

.dia {
  flex: 1 0 44px;
  max-width: 80px;
  text-align: center;
  font-size: 0.85rem;
}

.dia div {
  background: var(--dark-echo);
  border-radius: 4px 4px 0 0;
}

.informe {
  display: none;
}

@media (max-width: 991px) {
  .resultados {
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
  }
}
</style>

<style>
@media print {
  @page {
    size: A4;
    margin: 18mm;
  }

  body {
    background: white !important;
    padding: 0 !important;
    min-width: 0 !important;
  }

  body > *:not(.informe) {
    display: none !important;
  }

  .informe {
    display: block !important;
    color: #14212e;
    font-size: 12pt;
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
  }

  .informe header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    border-bottom: 3px solid var(--dark-echo);
    margin-bottom: 8mm;
  }

  .informe header p:last-child {
    text-align: right;
  }

  .informe h1 {
    font-size: 30pt;
    font-weight: 700;
    margin: 0;
  }

  .informe h2 {
    font-size: 15pt;
    font-weight: 700;
  }

  .informe section {
    margin-bottom: 10mm;
    break-inside: avoid;
  }

  .informe .cifras {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
  }

  .informe .cifras b {
    display: block;
    font-size: 36pt;
    line-height: 1.1;
  }

  .informe table {
    width: 100%;
    table-layout: auto;
  }

  .informe tr {
    background: none;
  }

  .informe th,
  .informe td {
    padding: 2mm 0;
    border-bottom: 1px solid #c3ced8;
    background: none !important;
    color: #14212e !important;
    font-size: 12pt;
  }

  .informe th:not(:first-child),
  .informe td:not(:first-child) {
    text-align: right;
  }
}
</style>
