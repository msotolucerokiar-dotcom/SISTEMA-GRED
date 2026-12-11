# Comprobaciones básicas de accesibilidad

Fecha: 10 de diciembre de 2026. Se inspeccionó la aplicación renderizada y autenticada mediante Edge, con cuentas y casos sintéticos.

## Comprobaciones observadas

- Teclado: después de Tab desde el inicio de página, en ambos roles se enfoca “Saltar al contenido”; `:focus-visible` aplica un contorno sólido de 3 px. El foco CSI del responsable usa `#1D5BBF`.
- Nombres: no quedaron botones ni controles de formulario sin nombre accesible en las pantallas recorridas. Durante la inspección se etiquetaron los motivos de disponibilidad y las entradas de catálogos y se repitieron las capturas.
- Estructura: las pantallas accesibles responden con un `<main>`, un encabezado H1 y `lang="es-PE"`; las tablas observadas incluyen encabezados; no se observaron imágenes raster sin `alt` ni gráficos declarados con `role="img"` sin alternativa textual.
- Menús: se verificaron mediante teclado el enlace de salto; navegación y dropdowns usan enlaces, botones o `<details>/<summary>` nativos. La supervisión administrativa devuelve 403 al locador, como corresponde.
- Movimiento: Chromium pudo emular `prefers-reduced-motion: reduce`; la aplicación conserva sus reglas `motion-reduce` y de movimiento reducido existentes.
- Gráficos de informes: barras y distribuciones se acompañan de listas o tablas con cantidades y proporciones; la distribución de estados expone un nombre accesible.
- Tipografía: el navegador renderizó Inter/Inter Variable en los paneles Responsable y Locador.

## Alcance

Es una comprobación básica de pantallas y controles visibles, no una auditoría completa de WCAG 2.2 AA. No se midieron contrastes de todo el contenido/estados ni se hizo un recorrido exhaustivo de cada diálogo, mensajes de validación, combinaciones de lector de pantalla o retorno de foco tras todas las acciones. La navegación teclado verificada se limita al foco inicial y al enlace de salto.
