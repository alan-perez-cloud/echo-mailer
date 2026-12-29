import { createRouter, createWebHistory } from 'vue-router'
 import Bandeja from '@/components/Bandeja.vue'
import Enviador_ from '@/components/Enviador_.vue'
import Campanas from '@/components/Campanas.vue'
import Archivos from '@/components/Archivos.vue'
import Cuentas from '@/components/Cuentas.vue'
import Fichas from '@/components/fichas/Fichas.vue'
import FichaPdf from '@/components/fichas/FichaPdf.vue'
import Login from '@/components/Login.vue'
import Usuario from '@/components/Usuario.vue'
import Registro from '@/components/Registro.vue'
import { protegerPanel } from '@/sesion'

const routes = [
  {
    path: '/bandeja',
    name: 'bandeja',
    component: Bandeja
  },
  {
    path: '/enviador-alterno',
    name: 'enviador_',
    component: Enviador_
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/enviador-alterno' 
  },
  {
    path: '/campanas',
    name: '/campanas',
    component: Campanas 
  },
  {
    path: '/archivos',
    name: '/archivos',
    component: Archivos
  },
  {
    path: '/cuentas',
    name: 'cuentas',
    component: Cuentas
  },
  {
    path: '/ficha/:campana/:paso?',
    name: 'ficha',
    component: Fichas
  },
  {
    path: '/ficha-pdf/:campana/:idioma',
    name: 'ficha-pdf',
    component: FichaPdf,
    meta: { sola: true }
  },
  {
    path: '/login',
    name: 'login',
    component: Login,
    meta: { sola: true }
  },
  {
    path: '/usuario',
    name: 'usuario',
    component: Usuario
  },
  {
    path: '/registro',
    name: 'registro',
    component: Registro
  }
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes
})

protegerPanel(router)

export default router
