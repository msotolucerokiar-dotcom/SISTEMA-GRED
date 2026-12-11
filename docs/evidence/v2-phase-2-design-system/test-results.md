# Resultados de verificación — Fase 2

**Fecha:** 11/12/2026. **Base:** `e1a544e15d8c492e8dde0b371b7c017afbe2fd24`. **Rama:** `feature/v2-design-system`.

## Pruebas y builds

| Comprobación | Resultado |
|---|---|
| `docker compose ... exec -T -e COMPOSER_PROCESS_TIMEOUT=600 app composer test` en PostgreSQL y PHP aislados | Aprobada: **70 pruebas, 1.730 aserciones, 0 fallos**, PHPUnit 11.5.57, PHP 8.3.37; 6:31.575. |
| `npm.cmd run build:css` | Aprobado; generó `public/assets/app.css`. npm informó que `caniuse-lite` está desactualizado, sin bloquear el build. |
| `node bin/check-design-tokens.cjs` | Aprobado: seis pares de texto normal pasan 4.5:1, ratios entre 5.47:1 y 15.23:1; cero fallos. Salida en `contrast.json`. |
| `node --check` para el capturador Edge y el verificador de tokens | Aprobado. |
| `php -l` para las dos vistas PHP modificadas y el sembrador sintético | Aprobado; sin errores de sintaxis. |
| `docker compose ... config --quiet` | Aprobado. |
| `git diff --check` | Aprobado; sin errores de whitespace. Git mostró advertencias normales de conversión LF/CRLF en Windows. |

La ejecución inicial de `composer test` expiró por el límite predeterminado de 300 segundos. La primera ejecución directa de PHPUnit completó 70 pruebas y detectó un fallo al guardar un adjunto: el `tmpfs` de la evidencia pertenecía a root. El override de pruebas ahora asigna únicamente ese directorio temporal a `www-data`; no cambia almacenamiento persistente ni código de producción. La repetición completa con límite ampliado pasó las 70 pruebas y 1.730 aserciones.

## Capturas autenticadas y regresión visual

Microsoft Edge headless, sesiones reales de prueba y datos sintéticos. Responsable CSI: 52 capturas, 0 overflow, 0 estados HTTP inesperados, 0 excepciones y 0 solicitudes fallidas. Locador CSI: 43 capturas, los mismos resultados. Inter Variable cargada en todas las vistas. Anchuras cubiertas por las rutas principales: 320, 375, 768, 1024, 1280 y 1440 px. La Atención rápida se revisó desde el expediente propio asignado.

Rutas sin permiso para el Locador devolvieron 403 esperados (`/technician/available`, `/technician/validations`, `/technician/reports` y `/csi/intern-supervision`); no se ampliaron grants para la prueba. La consola del Responsable registró avisos CSP por handlers/scripts inline de vistas existentes y un 404 de favicon; la consola del Locador registró las respuestas 403 de navegación y el mismo favicon ausente. No se observaron excepciones JavaScript ni cargas de red fallidas. Dos rutas SVG inválidas de iconos de exportación fueron corregidas y sus errores dejaron de aparecer. Véase el detalle por ruta en `visual/after/{manager,locador}/inspection.json`.

Las capturas de `visual/before/` preservan las referencias de Fase 5. La revisión comparativa confirmó la continuidad de estructura, navegación y paletas de cada perfil. `catalog.png` documenta el catálogo estático completo.

## Límites

El catálogo es demostrativo y no ejecuta acciones. Las evidencias de navegador usan cuentas/casos sintéticos, no pruebas con usuarios ni dispositivos físicos. Los avisos CSP existentes requieren una revisión de interacciones JavaScript fuera del alcance de esta consolidación visual. El cálculo de seis pares no constituye auditoría WCAG completa; tampoco se declara aceptación institucional.
