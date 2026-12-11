# Evidencias de validación — Fase 5

Fecha de inspección: 10 de diciembre de 2026. Rama: `feature/responsable-csi-phase-5-validation`. Base de trabajo: `82c5bd31dbfdc46c02cce1a4849396ae4585e16c`.

## Evidencias

- [Matriz de requisitos y escenarios analíticos](validation-matrix.md).
- [Inspección visual autenticada, Responsable y Locador](visual/README.md), con capturas de navegador para escritorio y tamaños responsive.
- [Comprobaciones básicas de accesibilidad](accessibility-checks.md).
- [Resultados de PHPUnit, Composer, assets y verificaciones finales](test-results.md).
- [CSV/PDF sintéticos](exports/) descargados en la sesión autenticada y verificados por estado, MIME type, cantidad de filas y firma PDF.
- [Actualización histórica aislada](historical-upgrade.md), incluidos datos sintéticos, verificaciones de relaciones y límite del esquema antiguo.
- `capture-authenticated.cjs` reproduce las capturas usando variables efímeras del proceso; no contiene usuarios ni contraseñas.
- `compose.browser.yml` reserva 18081 y 5433 en loopback con el proyecto Compose `gred-phase5-validation`; deja intacta la instalación local principal.

Las capturas representan páginas renderizadas tras iniciar sesión en formularios reales. No incluyen credenciales, cookies, datos personales institucionales ni sesiones.
