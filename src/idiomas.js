// idiomas de los medios: el nombre viene de media_contacts y el código es el de plantillas y fichas
const banderas = import.meta.glob("./assets/banderas/*.svg", {
  eager: true,
  import: "default",
});

const nombres = {
  esp: "Español",
  fr: "Francés",
  en: "Inglés",
  ru: "Ruso",
  uk: "Ucraniano",
  ko: "Coreano",
  jp: "Japonés",
};

export const listaIdiomas = Object.entries(nombres).map(([codigo, nombre]) => ({
  codigo,
  nombre,
}));

const codigos = {
  Spanish: "esp",
  French: "fr",
  English: "en",
  Russian: "ru",
  Ukrainian: "uk",
  Korean: "ko",
  Japanese: "jp",
};

export const codigoIdioma = (idioma) => codigos[idioma] || idioma || "";

export const nombreIdioma = (idioma) =>
  nombres[codigoIdioma(idioma)] || idioma || "";

export const banderaIdioma = (idioma) =>
  banderas[`./assets/banderas/${codigoIdioma(idioma)}.svg`];
