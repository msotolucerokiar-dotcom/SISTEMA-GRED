# Evidencia — V2 Fase 3: Practicante CSI

**Fecha de validación:** 11/12/2026 (America/Bogota). **Base de trabajo:** `1dfece87752518a70e2f5ef03299cfe31e015eca`. **Rama:** `feature/v2-practicante-csi`.
**Datos:** sintéticos. El email/password de navegador se recibieron solo por variables de entorno de proceso; no se guardaron en el repositorio. El archivo `seed-synthetic.php` crea fixtures temporales y no contiene cuentas ni credenciales fijas.

## Aislamiento

Se usó el proyecto Compose `gred-v2-phase3-practicante`, base PostgreSQL y almacenamiento privado en `tmpfs`, sin volúmenes nombrados ni puertos de base de datos publicados. Nginx se expuso solo en `127.0.0.1:18083`. No se montó ni modificó la base, archivos, volúmenes o configuración de `gred-soporte`. No se eliminaron imágenes, redes ni volúmenes. La suite final se corrió después de recrear el stack en una base vacía; los fixtures usados para capturas se perdieron con el tmpfs, pero las capturas permanecen aquí.

## Comprobaciones

- `docker compose ... exec app composer test` con `COMPOSER_PROCESS_TIMEOUT=600`: **72 pruebas, 1.777 aserciones, 0 fallos, 0 errores**. La salida completa está en [`phpunit-output.txt`](phpunit-output.txt).
- Lint PHP en `src`, `public`, `tests` y el seeder: todos los archivos informaron `No syntax errors detected`; salida en [`php-lint.txt`](php-lint.txt).
- `npm.cmd run build:assets`: CSS, assets GSAP y fuente local compilados. Solo apareció el aviso no bloqueante de `caniuse-lite` desactualizado.
- `node bin/check-design-tokens.cjs`: seis pares revisados; contraste de texto normal entre 5,47:1 y 15,23:1; cero fallos. No equivale a auditoría WCAG integral.
- `node --check`: 13 archivos `.js`/`.cjs` inspeccionados, sin errores.
- Edge headless autenticado, formulario de login real, 26 capturas/inspecciones de Inicio, Mis tareas, detalle devuelto, Mi actividad, perfil y notificaciones. Los cuatro paneles principales se verificaron a 1440 px y a 320, 375, 768, 1024 y 1280 px. Se midió también el viewport 1440 px.
- Resultado navegador: HTTP 200 en las rutas incluidas; cero overflow horizontal, controles sin nombre, errores de consola, excepciones JavaScript, respuestas HTTP 4xx/5xx o solicitudes fallidas. Inter Variable cargó en todas las vistas. Se verificaron foco inicial por teclado y emulación `prefers-reduced-motion`.
- Capturas e inspección: [`visual/practitioner/`](visual/practitioner/), índice [`inspection.json`](visual/practitioner/inspection.json). La distribución visual se revisó en escritorio y 320 px.

## Escenarios de autorización

`PdoTaskRepositoryTest` y `CsiOperationalFlowTest` comprueban entrega y corrección ordinarias, actor/fecha de registro supervisado, `submitted_at` nulo, `approved_by` del supervisor, permiso técnico revocado, asignación actual, supervisión activa, varios practicantes en un caso, bloqueo de duplicado, autoría propia y rechazo de solicitud terminal. La suite completa conserva las regresiones del trabajador, Responsable CSI y Locador CSI.

## Cambios observados durante la validación

El navegador reportó inicialmente un 404 de `/favicon.ico`. Nginx ahora entrega el `favicon.svg` ya existente para esa ruta con MIME `image/svg+xml`, sin redirección de origen ni modificación CSP. La pasada final quedó sin errores de red o CSP.

## Límites

La verificación se realizó en Edge headless y tamaños de viewport; no es prueba en dispositivos físicos ni validación con usuarios. Se revisaron seis pares de tokens, no todos los estados/páginas; no se declara cumplimiento WCAG completo. No se aplicaron migraciones nuevas. La implementación no representa política institucional formal.
