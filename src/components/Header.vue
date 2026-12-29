<template>
  <div class="echo-nav">
    <nav class="navbar navbar-expand-md bg-secondary fixed-top">
      <div class="container-fluid">
        <router-link class="navbar-brand" to="/enviador">
          <div class="logo-container">
        <div class="text-echo">
            <span>E</span><span>C</span><span>H</span><span>O</span>
        </div>
    </div>
        </router-link>

        <!-- en celular, dice en qué sección estamos -->
        <span v-if="seccion" class="seccion-actual">
          <i :class="seccion.icono" aria-hidden="true"></i>{{ seccion.nombre }}
        </span>

        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#navbarSupportedContent"
          aria-controls="navbarSupportedContent"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">

            <!-- MENÚ -->
             
          <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
            <li v-for="s in secciones" :key="s.ruta" class="nav-item echoLi">
              <router-link
                class="nav-link"
                :class="{ active: esActual(s) }"
                :to="s.ruta"
              ><i :class="s.icono" aria-hidden="true"></i> {{ s.nombre }}</router-link>
            </li>
          </ul>

          <!-- LOGIN -->

          <div class="d-flex align-items-center gap-3 text-white">
            <!-- <a href="#" class="d-flex align-items-center text-white text-decoration-none">
              <i class="fas fa-user me-1"></i> <span>Login</span>
            </a> -->
            <router-link to="/cuentas" class="d-flex flex-column align-items-center text-white text-decoration-none">
              <i class="bi bi-envelope-at" aria-hidden="true"></i>
              <span>Cuentas</span>
            </router-link>

          </div>

        </div>
      </div>
    </nav>

    <!-- en celular, las secciones van abajo -->
    <nav class="nav-movil" aria-label="Secciones">
      <router-link
        v-for="s in secciones"
        :key="s.ruta"
        :to="s.ruta"
        active-class="actual"
      >
        <i :class="s.icono" aria-hidden="true"></i>{{ s.nombre }}
      </router-link>
    </nav>
  </div>
</template>


<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
const $route = useRoute()

const secciones = [
  { ruta: "/enviador-alterno", nombre: "Crear", icono: "bi bi-plus-lg" },
  { ruta: "/bandeja", nombre: "Bandeja", icono: "bi bi-inbox" },
  { ruta: "/campanas", nombre: "Campañas", icono: "bi bi-megaphone" },
  { ruta: "/archivos", nombre: "Archivos", icono: "bi bi-folder2-open" },
]

// las fichas se crean desde Archivos
const esActual = (s) =>
  s.ruta === ($route.path.startsWith('/ficha/') ? '/archivos' : $route.path)

const seccion = computed(() =>
  [...secciones, { ruta: '/cuentas', nombre: 'Cuentas', icono: 'bi bi-envelope-at' }].find(
    esActual,
  ),
)
</script>

<style scoped>

nav.navbar {
   background: rgba(61, 61, 61, 0.15) !important;
 backdrop-filter: blur(10px) saturate(180%);
 -webkit-backdrop-filter: blur(10px) saturate(180%);
 color: var(--light-echo) !important;
 box-shadow: 0 2px 4px rgba(0,0,0,0.2);
 padding: 1px 20px;
 border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.echoLi .nav-link {
  color:var(--light-echo) !important;
  font-size: 1.1em;

  
  border-radius: 18px;
  
   
  margin-inline: 1px;
  padding-inline: 20px;
  
}

.echoLi .nav-link:hover{
  background-color: rgba(201, 204, 204, 0.514);
  border-radius: 18px;
  color: var(--dark-echo) !important;
  
  text-shadow: none;
  box-shadow: 1px 1px 2px rgba(233, 229, 229, 0.562) !important;
}


/* logo */

.logo-container {
            background: transparent;
            /* border: 1px solid #22c55e; */
            border-radius: 0.5rem;
            /* padding: 0.5rem; */
            display: flex;
            justify-content: center;
            align-items: center;
            width: fit-content;
            height: 50px;
            /* background: linear-gradient(45deg, #2c3e50, #4a627d); */
        }

        .text-echo {
            /* font-family: 'Open Sans', sans-serif; */
            font-family: "Ranchers", sans-serif;
  font-weight: 400;
  font-style: normal;
            
            font-size: 2.2rem;
            color: #ecf0f1;
            letter-spacing: 0.1em;
            position: relative;
            text-shadow: 2px 2px 5px rgba(0,0,0,0.3);
            perspective: 1000px;
        }

        .text-echo span {
            display: inline-block;
            transform-style: preserve-3d;
            transform-origin: center center;
            animation: echo-wave 2s infinite ease-in-out;
        }

        .text-echo span:nth-child(1) { animation-delay: 0s; }
        .text-echo span:nth-child(2) { animation-delay: 0.1s; }
        .text-echo span:nth-child(3) { animation-delay: 0.2s; }
        .text-echo span:nth-child(4) { animation-delay: 0.3s; }

        @keyframes echo-wave {
            0%, 100% { transform: translateZ(0) rotateY(0deg); opacity: 1; }
            50% { transform: translateZ(-10px) rotateY(5deg); opacity: 0.8; }
        }

.seccion-actual {
  display: none;
}

@media (max-width: 767px) {
  .seccion-actual {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-right: auto;
    padding-left: 12px;
    border-left: 1px solid rgba(255, 255, 255, 0.35);
    color: white;
    font-size: 1.1rem;
    font-weight: 600;
  }

  .seccion-actual i {
    color: var(--accion-echo);
  }
}

/* tablet y ventanas angostas: las secciones en la barra, sin menú desplegable */
@media (min-width: 768px) and (max-width: 991px) {
  nav.navbar {
    padding-inline: 8px;
  }

  .echoLi .nav-link {
    padding-inline: 10px;
    font-size: 1rem;
    white-space: nowrap;
  }
}
</style>
