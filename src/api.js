// La API está en la misma máquina que sirve el panel. Así funciona también desde el celular.
export const API =
  import.meta.env.VITE_API ||
  `${location.protocol}//${location.hostname}/prom_system/api`;
