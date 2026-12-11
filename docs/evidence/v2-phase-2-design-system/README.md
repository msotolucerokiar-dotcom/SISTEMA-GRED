# Evidencias de Fase 2 — Design System

**Objetivo:** documentar la consolidación visual y su regresión en pantallas autenticadas de Responsable CSI y Locador CSI.
**Base visual antes:** `docs/evidence/phase-5/visual/` (capturas autenticadas sintéticas existentes, conservadas sin alterar).
**Stack:** compose `gred-v2-phase2-design-system`, con base de datos PostgreSQL en `tmpfs` y uploads en `tmpfs`; no monta volúmenes persistentes.

## Evidencia

- `visual/before/`: capturas de Fase 5 tomadas como baseline previo. Las referencias históricas originales permanecen en su carpeta.
- `visual/after/`: capturas tras consolidar tokens, en sesión de Edge autenticada con datos sintéticos.
- `visual/inspection.json`: estados HTTP, landmarks, tamaño de viewport, overflow, tipografía y controles observados por ruta.
- `catalog.png`: captura del catálogo HTML estático completo, inspeccionada con Edge.
- `capture-authenticated.cjs`: reproducción del recorrido; credenciales solo por variables efímeras de proceso, no se guardan en el repositorio.
- `contrast.json`: cálculo automatizado por tokens fuente con WCAG relative luminance.
- `test-results.md`: comandos y resultados efectivamente observados en esta Fase.

## Inspección visual y de navegador

Capturas realizadas el 11/12/2026 con Microsoft Edge headless, inicio de sesión real en la aplicación y datos de demostración sintéticos. Responsable CSI: 52 capturas; Locador CSI: 43. Se revisaron pantallas autenticadas a 1440 px y vistas representativas en 320, 375, 768, 1024, 1280 y 1440 px (según perfil y ruta). Ambos perfiles tuvieron cero desbordamientos del documento, estados HTTP inesperados, excepciones JavaScript o solicitudes de red fallidas. Inter Variable se detectó cargada en todas las vistas inspeccionadas. La navegación por teclado recibió foco visible y el emulador `prefers-reduced-motion` respondió.

Las rutas `/technician/available`, `/technician/validations`, `/technician/reports` y `/csi/intern-supervision` devolvieron 403 donde la cuenta sintética no tenía el permiso asociado; son respuestas esperadas y se conservan como comprobación de acceso mínimo. Atención rápida se revisó desde el expediente asignado.

La consola registró 85 entradas para Responsable CSI: 74 bloqueos de handlers inline y 10 scripts inline por la política `script-src 'self'`, además de un `favicon.ico` 404. Para Locador CSI hubo 10 respuestas 403 esperadas y el mismo favicon 404. No aparecieron excepciones JavaScript ni fallos de carga. Los handlers inline pertenecen a vistas existentes y su refactor para cumplir CSP queda fuera del alcance visual de esta Fase; no se declara la consola limpia. Dos trazados SVG inválidos de exportación sí se corrigieron en las vistas, y no reaparecieron.

La matriz de pantallas y límites de las observaciones está en [`../phase-5/visual/README.md`](../phase-5/visual/README.md) y los controles básicos previos en [`../phase-5/accessibility-checks.md`](../phase-5/accessibility-checks.md). Esta evidencia no declara conformidad integral WCAG 2.2 AA ni aceptación institucional.
