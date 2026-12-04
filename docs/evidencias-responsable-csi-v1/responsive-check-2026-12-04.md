# Revisión visual responsive — 4 de diciembre de 2026

Se comprobó la página pública de acceso en Chrome headless, con emulación de viewport y captura en la parte superior. Las capturas PNG correspondientes están en `responsive-login/`.

| Viewport CSS | `documentElement.scrollWidth` | Resultado horizontal |
| ---: | ---: | --- |
| 320 px | 320 px | Sin desbordamiento |
| 375 px | 375 px | Sin desbordamiento |
| 768 px | 753 px | Sin desbordamiento |
| 1024 px | 1009 px | Sin desbordamiento |
| 1280 px | 1265 px | Sin desbordamiento |
| 1440 px | 1425 px | Sin desbordamiento |

La corrección responsive añade un track de grilla mínimo de cero y permite que los campos del formulario reduzcan su ancho. Se eliminó la dependencia de Google Fonts en acceso/cambio de contraseña y se usa Inter Variable local. Se añadió un favicon local; la petición comprobó HTTP 200. En la recarga final inspeccionada no hubo errores de consola, JavaScript ni respuestas HTTP fallidas.

**Alcance de esta evidencia:** solo cubre la página pública de acceso. No prueba visualmente rutas privadas ni flujos con sesión; requieren cuentas de prueba y revisión autenticada. No constituye una certificación WCAG.
