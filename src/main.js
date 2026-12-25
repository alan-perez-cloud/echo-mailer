// import './assets/main.css'
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap/dist/js/bootstrap.bundle.min.js'

import './assets/echo-style.css';


import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'

// al final, para que mande sobre los estilos de cada sección
import './assets/tema.css'
import './assets/movil.css'
import './assets/escenario.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
